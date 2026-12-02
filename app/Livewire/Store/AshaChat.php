<?php

namespace App\Livewire\Store;

use App\Mail\AshaEscalationMail;
use App\Models\Order;
use App\Models\OrderIssue;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StoreHour;
use App\Services\Asha\Asha;
use App\Support\Cart;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The floating Ask Asha chat. When a shopper needs a person it collects their
 * details, opens a case on the Issues Desk and emails staff.
 */
class AshaChat extends Component
{
    public const TOPICS = [
        'order' => 'A problem with my order',
        'safety' => 'Food safety or allergy',
        'product' => 'A product or store question',
        'other' => 'Something else',
    ];

    /** @var array<int, array{from: string, text: string, products?: array<int, int>, store?: bool}> */
    #[Locked]
    public array $messages = [];

    public string $question = '';

    public bool $handover = false;

    #[Locked]
    public string $category = 'enquiry';

    #[Locked]
    public string $summary = '';

    #[Locked]
    public ?string $reference = null;

    public string $name = '';

    public string $email = '';

    public string $orderNumber = '';

    public string $topic = '';

    public string $details = '';

    public function mount(): void
    {
        // The chat survives moving between pages.
        $this->messages = session('asha.messages', []);
        $this->name = (string) Auth::user()?->name;
        $this->email = (string) Auth::user()?->email;
    }

    public function send(Asha $asha): void
    {
        abort_unless(Asha::enabled(), 404);

        $this->validate(['question' => ['required', 'string', 'max:500']], ['question.required' => __('Type your question.')]);

        // Per visitor, plus a daily cap for the whole site, so costs stay bounded.
        $visitor = 'asha:'.request()->ip();
        $today = 'asha-day:'.now()->toDateString();

        if (RateLimiter::tooManyAttempts($visitor, 20) || RateLimiter::tooManyAttempts($today, (int) config('services.asha.daily_limit'))) {
            $this->addError('question', __('Asha is busy. Try again in a few minutes.'));

            return;
        }

        RateLimiter::hit($visitor, 600);
        RateLimiter::hit($today, 86400);

        $this->messages[] = ['from' => 'shopper', 'text' => trim($this->question)];
        $this->reset('question');

        $answer = $asha->answer($this->messages);
        $this->messages[] = ['from' => 'asha', 'text' => $answer['reply'], 'products' => $answer['product_ids'], 'store' => $answer['show_store_info']];
        $this->messages = array_slice($this->messages, -20);
        session(['asha.messages' => $this->messages]);

        if ($answer['needs_staff']) {
            $this->handover = true;
            $this->reference = null;
            $this->category = $answer['category'];
            $this->summary = $answer['summary'];
            $this->topic = ['safety' => 'safety', 'problem' => 'order'][$answer['category']] ?? 'product';
        }
    }

    public function clear(): void
    {
        session()->forget('asha.messages');
        $this->reset('messages', 'question', 'handover', 'reference', 'topic', 'details', 'summary', 'category', 'orderNumber');
        $this->resetErrorBag();
    }

    public function talkToTeam(): void
    {
        $this->handover = true;
        $this->reference = null;
    }

    public function escalate(): void
    {
        abort_unless(Asha::enabled(), 404);

        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'orderNumber' => ['nullable', 'string', 'max:40'],
            'topic' => ['required', 'in:'.implode(',', array_keys(self::TOPICS))],
            'details' => ['required', 'string', 'max:2000'],
        ], ['topic.required' => __('Select a topic.'), 'details.required' => __('Tell us a little more.')]);

        // A safety concern Asha spotted stays one, whatever topic is picked.
        $kind = $this->category === 'safety' || $this->topic === 'safety' ? 'safety' : ($this->topic === 'order' ? 'problem' : 'enquiry');

        $key = 'asha-case:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('email', __('Too many requests. Try again later.'));

            return;
        }

        RateLimiter::hit($key, 3600);

        $email = strtolower(trim($this->email));
        $number = strtoupper(ltrim(trim($this->orderNumber), '#'));
        // Only link an order that belongs to the email given.
        $order = $number === '' ? null : Order::where('number', $number)->get()
            ->first(fn (Order $o) => strtolower((string) $o->contact_email) === $email || (Auth::id() && $o->user_id === Auth::id()));

        $transcript = collect($this->messages)
            ->map(fn ($m) => ($m['from'] === 'shopper' ? 'Shopper: ' : 'Asha: ').$m['text'])
            ->implode("\n");

        $issue = OrderIssue::create([
            'reference' => 'IS-'.now()->format('ymd').'-'.Str::upper(Str::random(4)),
            'order_id' => $order?->id,
            'user_id' => Auth::id(),
            'contact_name' => trim($this->name),
            'contact_email' => $email,
            'kind' => $kind,
            'channel' => OrderIssue::CHANNEL_WEBSITE,
            'status' => OrderIssue::STATUS_NEW,
            'description' => trim('Topic: '.self::TOPICS[$this->topic]."\n".trim($this->details)
                .($this->summary ? "\n\nAsha's summary: ".$this->summary : '')
                .($number !== '' && ! $order ? "\nOrder number given (not matched): {$number}" : '')
                ."\n\nChat with Asha:\n".$transcript),
            'reported_at' => now(),
            'due_at' => now()->addHours((int) Setting::get('issue_response_hours', 24)),
            'item_instruction' => $kind === 'safety' ? 'keep' : 'none',
        ]);
        $issue->events()->create(['type' => 'opened', 'actor' => 'customer', 'note' => 'Passed on by Asha']);

        $to = Setting::get('asha_alert_email') ?: Setting::get('support_email', 'support@isaleeeko.com');

        try {
            Mail::to($to)->send(new AshaEscalationMail($issue));
        } catch (\Throwable $e) {
            report($e); // the case is on the Issues Desk even if the email fails
        }

        $this->reference = $issue->reference;
        $this->handover = false;
        $this->reset('details', 'orderNumber');
    }

    public function render()
    {
        $ids = collect($this->messages)->pluck('products')->flatten()->filter()->unique();

        return view('livewire.store.asha-chat', [
            'products' => $ids->isEmpty() ? collect() : Product::forCard()->whereKey($ids)->get()->keyBy('id'),
            'hours' => collect($this->messages)->contains(fn ($m) => ! empty($m['store']))
                ? StoreHour::orderBy('weekday')->get() : collect(),
            'cartCount' => app(Cart::class)->count(),
        ]);
    }
}

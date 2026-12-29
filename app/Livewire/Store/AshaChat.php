<?php

namespace App\Livewire\Store;

use App\Mail\AshaCaseReceivedMail;
use App\Mail\AshaEscalationMail;
use App\Models\Order;
use App\Models\OrderIssue;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Setting;
use App\Models\StoreHour;
use App\Services\Asha\Asha;
use App\Services\Asha\SlackAlert;
use App\Services\Loyalty\SquareLoyalty;
use App\Services\Baskets\BudgetBuilder;
use App\Services\Kitchen\RecipeResolver;
use App\Services\Kitchen\ResolvedLine;
use App\Services\Kitchen\ResolvedRecipe;
use App\Support\Cart;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The floating Ask Asha chat. Asha answers; the shop's own code prices
 * recipes against a budget, adds ingredients to the basket and shows an
 * order's status once the shopper proves it is theirs. Nothing goes to
 * staff until the shopper says yes and fills in the contact form.
 *
 * The conversation lives in this visitor's session only, and Clear wipes it.
 */
class AshaChat extends Component
{
    public const TOPICS = [
        'order' => 'A problem with my order',
        'safety' => 'Food safety or allergy',
        'product' => 'A product or store question',
        'other' => 'Something else',
    ];

    /** @var array<int, array<string, mixed>> */
    #[Locked]
    public array $messages = [];

    public string $question = '';

    /** Asha has asked whether to pass this to the team. */
    #[Locked]
    public bool $offer = false;

    public bool $handover = false;

    #[Locked]
    public string $category = 'enquiry';

    #[Locked]
    public string $summary = '';

    #[Locked]
    public ?string $reference = null;

    /** An order number waiting for the shopper's email. */
    #[Locked]
    public ?string $pendingOrder = null;

    public string $orderEmail = '';

    /** The small basket inside the chat. */
    public bool $cartOpen = false;

    /** Variations just added from the chat, to show "Added". */
    #[Locked]
    public array $added = [];

    public string $name = '';

    public string $email = '';

    public string $orderNumber = '';

    public string $topic = '';

    public string $details = '';

    public function mount(): void
    {
        // The chat survives moving between pages, for this visitor only.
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
        $this->offer = $this->handover = false;
        $this->reference = $this->pendingOrder = null;

        $answer = $asha->answer($this->messages);
        $message = ['from' => 'asha', 'text' => $answer['reply'], 'products' => $answer['product_ids'], 'store' => $answer['show_store_info']];

        if ($answer['recipe_id'] && ($recipe = Recipe::approved()->find($answer['recipe_id']))) {
            $message['recipe'] = $this->recipeCard($recipe, $answer['people'], $answer['budget_cents']);
            $message['products'] = [];
        } elseif ($answer['budget_cents']) {
            $this->useBudget($answer['budget_cents']);
            $message['budget'] = $answer['budget_cents'];
        }

        if ($answer['order_number'] !== '') {
            $order = $this->ownOrder($answer['order_number'], null);
            $order ? $message['order'] = $this->orderCard($order) : $this->pendingOrder = $answer['order_number'];
        }

        if ($answer['account'] !== '') {
            $message = $this->withAccount($message, $answer['account']);
        }

        $this->say($message);

        if ($answer['offer_staff']) {
            $this->offer = true;
            $this->category = $answer['category'];
            $this->summary = $answer['summary'];
            $this->topic = ['safety' => 'safety', 'problem' => 'order'][$answer['category']] ?? 'product';
        }
    }

    // ----- The signed-in shopper's own points and orders --------------------

    /**
     * Looked up by the shop and shown in the chat; never sent to the AI.
     *
     * @param  array<string, mixed>  $message
     * @return array<string, mixed>
     */
    private function withAccount(array $message, string $about): array
    {
        if (! Auth::check()) {
            $message['account'] = ['text' => __('Sign in to see your points and orders here.'), 'url' => route('login'), 'label' => __('Sign in')];

            return $message;
        }

        if ($about === 'orders') {
            $orders = Order::with('items')->where('user_id', Auth::id())->latest('id')->take(3)->get();
            $message['orders'] = $orders->map(fn (Order $o) => $this->orderCard($o))->all();
            $message['account'] = ['text' => $orders->isEmpty() ? __('You have no orders yet.') : __('Your most recent orders:'), 'url' => route('account.orders'), 'label' => __('See all orders')];

            return $message;
        }

        $progress = app(SquareLoyalty::class)->progress(Auth::user(), false);
        $text = match (true) {
            ! $progress->enabled || ! $progress->available => __('I can’t load your points right now. Your rewards page has the latest.'),
            ! $progress->phone => __('Add your phone number on your rewards page so we can find your points.'),
            default => __('You have :points points. :remaining more to your next reward.', ['points' => $progress->points, 'remaining' => $progress->remaining()]),
        };
        $message['account'] = ['text' => $text, 'url' => route('account.rewards'), 'label' => __('See my rewards')];

        return $message;
    }

    // ----- Team handover: only after the shopper says yes -------------------

    public function acceptOffer(): void
    {
        $this->offer = false;
        $this->handover = true;
        $this->reference = null;
    }

    public function declineOffer(): void
    {
        $this->offer = false;
        $this->say(['from' => 'asha', 'text' => __('No problem. Is there anything else I can help you with?')]);
    }

    public function talkToTeam(): void
    {
        $this->offer = false;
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

        $key = 'asha-case:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('email', __('Too many requests. Try again later.'));

            return;
        }

        RateLimiter::hit($key, 3600);

        // A safety concern Asha spotted stays one, whatever topic is picked.
        $kind = $this->category === 'safety' || $this->topic === 'safety' ? 'safety' : ($this->topic === 'order' ? 'problem' : 'enquiry');
        $email = strtolower(trim($this->email));
        $number = strtoupper(ltrim(trim($this->orderNumber), '#'));
        $order = $number === '' ? null : $this->ownOrder($number, $email);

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

        SlackAlert::send($issue);

        try {
            Mail::to($email)->send(new AshaCaseReceivedMail($issue));
        } catch (\Throwable $e) {
            report($e);
        }

        $this->reference = $issue->reference;
        $this->handover = false;
        $this->reset('details', 'orderNumber');
    }

    // ----- Basket inside the chat -------------------------------------------

    /** Add one size of a product shown in the chat. */
    public function addItem(int $variation): void
    {
        $cart = app(Cart::class);

        if ($cart->add($variation)) {
            $this->added[] = $variation;
        }

        $this->cartChanged($cart);
    }

    /** "Add all": the chosen size of each product card in one message. */
    public function addAll(array $variations): void
    {
        $cart = app(Cart::class);

        foreach (array_slice(array_unique(array_map('intval', $variations)), 0, 12) as $id) {
            if ($cart->add($id)) {
                $this->added[] = $id;
            }
        }

        $this->cartChanged($cart);
    }

    public function toggleCart(): void
    {
        $this->cartOpen = ! $this->cartOpen;
    }

    public function changeQuantity(int $variation, int $by): void
    {
        $cart = app(Cart::class);
        $cart->setQuantity($variation, $cart->quantity($variation) + ($by > 0 ? 1 : -1));
        $this->cartChanged($cart);
    }

    public function removeItem(int $variation): void
    {
        $cart = app(Cart::class);
        $cart->remove($variation);
        $this->cartChanged($cart);
    }

    private function cartChanged(Cart $cart): void
    {
        $this->added = array_slice(array_values(array_unique($this->added)), -30);
        $this->dispatch('cart-updated', count: $cart->count());
        $this->dispatch('budget-updated');
    }

    // ----- Recipes and budget -----------------------------------------------

    /**
     * Add one recipe card's required ingredients, in their quantities, to the
     * basket, plus any optional ones the shopper ticked. Optional items are
     * never added unless ticked, so the basket matches the total shown.
     *
     * @param  array<int, int|string>  $optional  variation ids of the ticked optional items
     */
    public function addRecipe(int $index, array $optional = []): void
    {
        $card = $this->messages[$index]['recipe'] ?? null;

        if (! $card) {
            return;
        }

        $cart = app(Cart::class);
        $added = 0;

        $ticked = array_map('intval', $optional);

        foreach ($card['lines'] as $line) {
            if ($line['optional'] && ! in_array($line['variation'], $ticked, true)) {
                continue;
            }

            if ($line['variation'] && $cart->add($line['variation'], $line['quantity'])) {
                $added++;
            }
        }

        $this->messages[$index]['recipe']['added'] = $added;
        session(['asha.messages' => $this->messages]);
        $this->dispatch('cart-updated', count: $cart->count());
        $this->dispatch('budget-updated');
    }

    /**
     * @return array<string, mixed>
     */
    private function recipeCard(Recipe $recipe, int $people, ?int $budget): array
    {
        $resolver = app(RecipeResolver::class);
        $people = $people ?: max(1, (int) ($recipe->base_servings ?: 4));
        $usual = $resolver->resolve($recipe, $people);
        $chosen = $usual;
        $cheaper = false;

        if ($budget) {
            $this->useBudget($budget);
            $cheapest = $resolver->resolve($recipe, $people, 'cheapest');

            // Over budget: switch to the cheapest packs and brands we stock.
            if ($usual->totalCents() > $budget && $cheapest->totalCents() < $usual->totalCents()) {
                $chosen = $cheapest;
                $cheaper = true;
            }
        }

        $total = $chosen->totalCents();

        return [
            'id' => $recipe->id,
            'title' => $recipe->title,
            'image' => $recipe->image_url ?: $recipe->image,
            'url' => route('kitchen.recipe', $recipe),
            'people' => $people,
            'budget' => $budget,
            'total' => $total,
            'usual_total' => $usual->totalCents(),
            'cheaper' => $cheaper,
            'missing' => $chosen->missingRequired()->map(fn (ResolvedLine $l) => $l->ingredient->name)->values()->all(),
            'lines' => $this->lines($chosen),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function lines(ResolvedRecipe $resolved): array
    {
        return $resolved->lines
            ->sortBy(fn (ResolvedLine $l) => $l->role === 'required' ? 0 : 1)
            ->map(fn (ResolvedLine $l) => [
                'ingredient' => $l->ingredient->name,
                'optional' => $l->role !== 'required',
                'variation' => $l->variation?->id,
                'product' => $l->variation?->product_id,
                'name' => $l->variation ? trim($l->variation->product->name.' '.$l->variation->name) : null,
                'quantity' => $l->quantity,
                'cents' => $l->totalCents(),
            ])->values()->all();
    }

    /** Turn on Build My Basket with this budget, as the basket would. */
    private function useBudget(int $cents): void
    {
        app(BudgetBuilder::class)->setBudget($cents);
        $this->dispatch('budget-updated');
    }

    // ----- Order status: only for the order's own shopper -------------------

    public function checkOrder(): void
    {
        $this->validate(['orderEmail' => ['required', 'email:rfc', 'max:255']], ['orderEmail.required' => __('Enter the email you used for the order.')]);

        $key = 'asha-order:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 6)) {
            $this->addError('orderEmail', __('Too many tries. Try again later.'));

            return;
        }

        RateLimiter::hit($key, 3600);

        $order = $this->pendingOrder ? $this->ownOrder($this->pendingOrder, strtolower(trim($this->orderEmail))) : null;
        $number = $this->pendingOrder;
        $this->reset('orderEmail');
        $this->pendingOrder = null;

        $this->say($order
            ? ['from' => 'asha', 'text' => __('Here is order :number.', ['number' => $order->number]), 'order' => $this->orderCard($order)]
            : ['from' => 'asha', 'text' => __('I couldn’t find order :number with that email. Check both and try again, or ask me to pass this to the team.', ['number' => $number])]);
    }

    /** The order, if the email given or the signed-in shopper owns it. */
    private function ownOrder(string $number, ?string $email): ?Order
    {
        $number = strtoupper(ltrim(trim($number), '#'));

        return Order::with('items')->where('number', $number)->get()
            ->first(fn (Order $o) => ($email && strtolower((string) $o->contact_email) === $email) || (Auth::id() && $o->user_id === Auth::id()));
    }

    /**
     * @return array<string, mixed>
     */
    private function orderCard(Order $order): array
    {
        $tz = config('shop.timezone');

        return [
            'number' => $order->number,
            'status' => $order->statusLabel(),
            'stage' => $order->stageLabel(),
            'pickup' => $order->pickup_starts_at
                ? $order->pickup_starts_at->timezone($tz)->format('D j M, g:ia').($order->pickup_ends_at ? ' - '.$order->pickup_ends_at->timezone($tz)->format('g:ia') : '')
                : null,
            'items' => (int) $order->items->sum('quantity'),
            'total' => $order->total_cents,
        ];
    }

    // ----- Housekeeping -------------------------------------------------------

    public function clear(): void
    {
        session()->forget('asha.messages');
        $this->reset('messages', 'added', 'cartOpen', 'question', 'offer', 'handover', 'reference', 'pendingOrder', 'orderEmail', 'topic', 'details', 'summary', 'category', 'orderNumber');
        $this->resetErrorBag();
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private function say(array $message): void
    {
        $this->messages[] = $message;
        $this->messages = array_slice($this->messages, -20);
        session(['asha.messages' => $this->messages]);
    }

    public function render()
    {
        $ids = collect($this->messages)->pluck('products')->flatten()->filter()->unique();

        return view('livewire.store.asha-chat', [
            'products' => $ids->isEmpty() ? collect() : Product::forCard()->with('variations')->whereKey($ids)->get()->keyBy('id'),
            'cartLines' => $this->cartOpen ? app(Cart::class)->lines() : collect(),
            'hours' => collect($this->messages)->contains(fn ($m) => ! empty($m['store']))
                ? StoreHour::orderBy('weekday')->get() : collect(),
            'cartCount' => app(Cart::class)->count(),
            'budget' => app(BudgetBuilder::class)->status(),
        ]);
    }
}

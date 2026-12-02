<?php

use App\Livewire\Store\AshaChat;
use App\Mail\AshaEscalationMail;
use App\Models\OrderIssue;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Asha\Asha;
use Database\Seeders\DemoCatalogSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    config(['services.asha.enabled' => true, 'services.gemini.key' => 'test-key']);
});

function geminiSays(array $answer): void
{
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['steps' => [
        ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode($answer)]]],
    ]])]);
}

it('is hidden unless switched on', function () {
    config(['services.asha.enabled' => false]);

    $this->get('/')->assertOk()->assertDontSeeLivewire(AshaChat::class);
});

it('answers with Gemini and keeps email addresses out of the request', function () {
    geminiSays(['reply' => 'We open at 9.', 'needs_staff' => false, 'category' => 'enquiry', 'summary' => '']);

    Livewire::test(AshaChat::class)
        ->set('question', 'When do you open? I am ada@example.com')
        ->call('send')
        ->assertSee('We open at 9.')
        ->assertSet('handover', false);

    Http::assertSent(fn (Request $r) => $r['store'] === false && ! str_contains($r['input'], 'ada@example.com'));
});

it('opens a case and emails staff when a person is needed', function () {
    Mail::fake();
    Setting::put('asha_alert_email', 'team@example.com');
    geminiSays(['reply' => 'Let me pass this on.', 'needs_staff' => true, 'category' => 'safety', 'summary' => 'Spoiled fish.']);

    Livewire::test(AshaChat::class)
        ->set('question', 'My fish was spoiled')
        ->call('send')
        ->assertSet('handover', true)
        ->set('name', 'Ada')
        ->set('email', 'ada@example.com')
        ->assertSet('topic', 'safety')
        ->set('details', 'It smelled bad when I opened it.')
        ->call('escalate')
        ->assertHasNoErrors();

    $issue = OrderIssue::sole();
    expect($issue->kind)->toBe('safety')->and($issue->description)->toContain('Spoiled fish.');
    Mail::assertSent(AshaEscalationMail::class, fn ($mail) => $mail->hasTo('team@example.com'));
});

it('offers the team when the AI fails', function () {
    Http::fake(['*' => Http::response('down', 500)]);

    expect(app(Asha::class)->answer([['from' => 'shopper', 'text' => 'Hi']])['needs_staff'])->toBeTrue();
});

it('shows only products it offered the AI, as cards that can be added', function () {
    $this->seed(DemoCatalogSeeder::class);
    $okra = Product::where('slug', 'fresh-okra')->firstOrFail();
    geminiSays(['reply' => 'Here you go.', 'needs_staff' => false, 'category' => 'enquiry', 'summary' => '', 'product_ids' => [$okra->id, 999999], 'show_store_info' => true]);

    Livewire::test(AshaChat::class)
        ->set('question', 'Do you have okra?')
        ->call('send')
        ->assertSee($okra->name)
        ->assertSee('333 Main St')
        ->assertSee('cart-add', false)
        ->assertSet('messages.1.products', [$okra->id]);
});

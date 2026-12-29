<?php

use App\Livewire\Admin\AshaKnowledgeManager;
use App\Livewire\Store\AshaChat;
use App\Mail\AshaEscalationMail;
use App\Models\AshaKnowledge;
use App\Models\AshaUnanswered;
use App\Models\Order;
use App\Models\OrderIssue;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Setting;
use App\Models\User;
use App\Services\Asha\Asha;
use App\Services\Baskets\BudgetBuilder;
use App\Support\Cart;
use Database\Seeders\DemoCatalogSeeder;
use Database\Seeders\KitchenSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    config(['services.asha.enabled' => true, 'services.gemini.key' => 'test-key']);
});

function geminiSays(array $answer): void
{
    $answer += ['reply' => 'OK.', 'offer_staff' => false, 'category' => 'enquiry', 'summary' => '', 'product_ids' => [], 'show_store_info' => false,
        'recipe_id' => 0, 'people' => 0, 'budget' => 0, 'unanswered' => '', 'order_number' => '', 'account' => ''];

    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['steps' => [
        ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode($answer)]]],
    ]])]);
}

it('is hidden unless switched on', function () {
    config(['services.asha.enabled' => false]);

    $this->get('/')->assertOk()->assertDontSeeLivewire(AshaChat::class);
});

it('answers with Gemini, sends staff answers, and keeps email addresses out', function () {
    AshaKnowledge::create(['question' => 'When does fresh fish arrive?', 'answer' => 'Every Thursday morning.']);
    AshaKnowledge::create(['question' => 'Old answer', 'answer' => 'Hidden', 'is_active' => false]);
    geminiSays(['reply' => 'Fresh fish arrives every Thursday.']);

    Livewire::test(AshaChat::class)
        ->set('question', 'what day is fish delivered? I am ada@example.com')
        ->call('send')
        ->assertSee('Fresh fish arrives every Thursday.')
        ->assertSet('offer', false);

    Http::assertSent(fn (Request $r) => $r['store'] === false
        && ! str_contains($r['input'], 'ada@example.com')
        && str_contains($r['system_instruction'], 'Every Thursday morning.')
        && ! str_contains($r['system_instruction'], 'Hidden'));
});

it('asks before showing the contact form, then opens a case and emails staff', function () {
    Mail::fake();
    Setting::put('asha_alert_email', 'team@example.com');
    geminiSays(['reply' => 'I am sorry. Shall I pass this to the team?', 'offer_staff' => true, 'category' => 'safety', 'summary' => 'Spoiled fish.']);

    $chat = Livewire::test(AshaChat::class)
        ->set('question', 'My fish was spoiled')
        ->call('send')
        ->assertSet('offer', true)
        ->assertSet('handover', false)
        ->assertDontSee('Submit Request');

    $chat->call('acceptOffer')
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

it('opens no case when the shopper says no', function () {
    geminiSays(['reply' => 'I do not know. Shall I ask the team?', 'offer_staff' => true, 'unanswered' => 'no_answer']);

    Livewire::test(AshaChat::class)
        ->set('question', 'Do you sell gift cards?')
        ->call('send')
        ->call('declineOffer')
        ->assertSet('offer', false)
        ->assertSet('handover', false);

    expect(OrderIssue::count())->toBe(0)
        ->and(AshaUnanswered::sole()->question)->toBe('Do you sell gift cards?');
});

it('groups repeats of an unanswered question', function () {
    AshaUnanswered::record('Do you sell gift cards?');
    AshaUnanswered::record('do you sell gift cards');

    expect(AshaUnanswered::sole()->times_asked)->toBe(2);
});

it('offers the team when the AI fails', function () {
    Http::fake(['*' => Http::response('down', 500)]);

    expect(app(Asha::class)->answer([['from' => 'shopper', 'text' => 'Hi']])['offer_staff'])->toBeTrue();
});

it('shows only products it offered the AI, as cards that can be added', function () {
    $this->seed(DemoCatalogSeeder::class);
    $okra = Product::where('slug', 'fresh-okra')->firstOrFail();
    geminiSays(['reply' => 'Here you go.', 'product_ids' => [$okra->id, 999999], 'show_store_info' => true]);

    Livewire::test(AshaChat::class)
        ->set('question', 'Do you have okra?')
        ->call('send')
        ->assertSee($okra->name)
        ->assertSee('333 Main St')
        ->assertSet('messages.1.products', [$okra->id]);
});

it('prices a recipe against a budget, turns on Build My Basket and adds the ingredients', function () {
    $this->seed(DemoCatalogSeeder::class);
    $this->seed(KitchenSeeder::class);
    $recipe = Recipe::approved()->whereHas('ingredients')->firstOrFail();
    geminiSays(['reply' => 'Here is what you need.', 'recipe_id' => $recipe->id, 'budget' => 30]);

    $chat = Livewire::test(AshaChat::class)
        ->set('question', 'I have just $30 for '.$recipe->title)
        ->call('send')
        ->assertSee($recipe->title)
        ->assertSee('Your budget');

    expect(app(BudgetBuilder::class)->budget())->toBe(3000);

    $card = $chat->get('messages.1.recipe');
    expect($card['lines'])->not->toBeEmpty();

    $chat->call('addRecipe', 1)->assertDispatched('cart-updated');
    expect(app(Cart::class)->count())->toBeGreaterThan(0);
});

it('logs a recipe it does not have', function () {
    geminiSays(['reply' => 'We do not have that recipe yet.', 'unanswered' => 'no_recipe', 'recipe_id' => 12345]);

    Livewire::test(AshaChat::class)
        ->set('question', 'ingredients for ackee and saltfish')
        ->call('send')
        ->assertSet('messages.1.recipe', null);

    expect(AshaUnanswered::sole()->reason)->toBe('no_recipe');
});

it('shows an order only to someone with its email', function () {
    $order = Order::create([
        'number' => 'ISA-ASHA01',
        'status' => Order::STATUS_PAID,
        'fulfilment' => 'pickup',
        'contact_name' => 'Kemi',
        'contact_email' => 'kemi@example.com',
        'pickup_starts_at' => now()->addDay(),
        'pickup_ends_at' => now()->addDay()->addHours(2),
        'subtotal_cents' => 848,
        'total_cents' => 848,
        'payment_method' => 'card',
        'placed_at' => now(),
    ]);

    $ask = function () use ($order) {
        geminiSays(['reply' => 'Let me check.', 'order_number' => $order->number]);

        return Livewire::test(AshaChat::class)
            ->set('question', 'Where is order '.$order->number.'?')
            ->call('send')
            ->assertSet('pendingOrder', $order->number);
    };

    // A stranger with the number sees nothing.
    $ask()->set('orderEmail', 'someone@else.com')
        ->call('checkOrder')
        ->assertSet('pendingOrder', null)
        ->assertDontSee($order->stageLabel())
        ->assertSee('couldn’t find');

    // The shopper who placed it sees its status.
    $ask()->set('orderEmail', 'Kemi@example.com')
        ->call('checkOrder')
        ->assertSee($order->stageLabel());
});

it('lets managers add answers and clear unanswered questions', function () {
    $manager = User::factory()->create(['is_admin' => true, 'is_active' => true, 'role' => User::ROLE_MANAGER]);
    $associate = User::factory()->create(['is_admin' => true, 'is_active' => true, 'role' => User::ROLE_ASSOCIATE]);
    AshaUnanswered::record('Do you sell gift cards?');

    $this->actingAs($associate)->get('/admin/asha')->assertForbidden();
    $this->actingAs($manager)->get('/admin/asha')->assertOk()->assertSee('Do you sell gift cards?');

    Livewire::actingAs($manager)->test(AshaKnowledgeManager::class)
        ->call('answerQuestion', AshaUnanswered::sole()->id)
        ->assertSet('question', 'Do you sell gift cards?')
        ->set('answer', 'Not yet, but soon.')
        ->call('save')
        ->assertHasNoErrors();

    expect(AshaKnowledge::sole()->answer)->toBe('Not yet, but soon.')
        ->and(AshaUnanswered::sole()->resolved_at)->not->toBeNull();
});

it('shows every size of a product and adds the one picked', function () {
    $this->seed(DemoCatalogSeeder::class);
    $product = Product::has('variations')->firstOrFail();
    $small = $product->variations()->create(['name' => 'Trial size', 'price_cents' => 150, 'stock_quantity' => 5, 'sort_order' => 99]);
    geminiSays(['reply' => 'Here it is.', 'product_ids' => [$product->id]]);

    $chat = Livewire::test(AshaChat::class)
        ->set('question', 'Do you have '.$product->name.'?')
        ->call('send')
        ->assertSee('Trial size');

    $chat->call('addItem', $small->id)->assertDispatched('cart-updated');
    expect(app(Cart::class)->quantity($small->id))->toBe(1);
});

it('opens a small basket in the chat and changes quantities there', function () {
    $this->seed(DemoCatalogSeeder::class);
    $variation = Product::forCard()->get()->first->inStock()->defaultVariation;
    app(Cart::class)->add($variation->id);

    $chat = Livewire::test(AshaChat::class)
        ->call('toggleCart')
        ->assertSee('Your basket')
        ->assertSee($variation->product->localized_name)
        ->assertSee('Checkout')
        ->call('changeQuantity', $variation->id, 1);

    expect(app(Cart::class)->quantity($variation->id))->toBe(2);

    $chat->call('removeItem', $variation->id);
    expect(app(Cart::class)->count())->toBe(0);
});

it('adds only the required ingredients unless optional ones are ticked', function () {
    $this->seed(DemoCatalogSeeder::class);
    $this->seed(KitchenSeeder::class);
    $recipe = Recipe::approved()->get()->first(function (Recipe $r) {
        $lines = collect(app(\App\Services\Kitchen\RecipeResolver::class)->resolve($r, 4)->lines);

        return $lines->contains(fn ($l) => $l->role !== 'required' && $l->available())
            && $lines->contains(fn ($l) => $l->role === 'required' && $l->available());
    });
    expect($recipe)->not->toBeNull();

    $ask = function () use ($recipe) {
        geminiSays(['reply' => 'Here is what you need.', 'recipe_id' => $recipe->id, 'people' => 4]);

        return Livewire::test(AshaChat::class)->set('question', 'Something for '.$recipe->title)->call('send');
    };

    $chat = $ask();
    $lines = collect($chat->get('messages.1.recipe.lines'))->filter(fn ($l) => $l['variation']);
    $required = $lines->where('optional', false);
    $optional = $lines->where('optional', true);
    $chat->assertSee('Total (required items)');

    $chat->call('addRecipe', 1, []);
    expect(app(Cart::class)->count())->toBe((int) $required->sum('quantity'));

    // Ticking an optional item adds it as well.
    session()->forget('cart');
    $chat = $ask();
    $chat->call('addRecipe', 1, [$optional->first()['variation']]);
    expect(app(Cart::class)->count())->toBe((int) ($required->sum('quantity') + $optional->first()['quantity']));
});

it('shows a signed-in shopper their own orders without sending them to the AI', function () {
    $user = \App\Models\User::factory()->create();
    geminiSays(['reply' => 'Here they are.', 'account' => 'orders']);

    Livewire::actingAs($user)->test(AshaChat::class)
        ->set('question', 'show my order history')
        ->call('send')
        ->assertSee('You have no orders yet.');
});

it('asks a guest to sign in for points', function () {
    geminiSays(['reply' => 'Here.', 'account' => 'points']);

    Livewire::test(AshaChat::class)->set('question', 'how many points do I have?')->call('send')
        ->assertSee('Sign in to see your points and orders here.');
});

it('does not show products to someone reporting a problem', function () {
    $this->seed(DemoCatalogSeeder::class);
    $product = \App\Models\Product::firstOrFail();
    geminiSays(['reply' => 'Sorry to hear that.', 'category' => 'problem', 'product_ids' => [$product->id]]);

    Livewire::test(AshaChat::class)->set('question', 'can I return '.$product->name)->call('send')
        ->assertSet('messages.1.products', []);
});

it('emails the shopper a confirmation when they contact the team', function () {
    Mail::fake();

    Livewire::test(AshaChat::class)
        ->call('talkToTeam')
        ->set('name', 'Ada')->set('email', 'ada@example.com')->set('topic', 'other')->set('details', 'Please call me.')
        ->call('escalate')
        ->assertHasNoErrors();

    Mail::assertSent(\App\Mail\AshaCaseReceivedMail::class, fn ($m) => $m->hasTo('ada@example.com'));
});

it('posts a short alert to Slack when a case is passed on, and never the chat transcript', function () {
    Mail::fake();
    Setting::put('asha_slack_webhook', 'https://hooks.slack.com/services/T000/B000/XXXX');
    geminiSays(['reply' => 'Shall I pass this to the team?', 'offer_staff' => true, 'category' => 'enquiry', 'summary' => 'Wants a callback.']);
    Http::fake(['hooks.slack.com/*' => Http::response('ok')] + []);

    Livewire::test(AshaChat::class)
        ->set('question', 'Can someone call me about a bulk order?')
        ->call('send')
        ->call('acceptOffer')
        ->set('name', 'Ada')->set('email', 'ada@example.com')->set('topic', 'other')
        ->set('details', 'Please call after 5pm.')
        ->call('escalate')
        ->assertHasNoErrors();

    $issue = OrderIssue::sole();
    Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://hooks.slack.com/services/')
        && str_contains($r['text'], $issue->reference)
        && str_contains($r['text'], 'ada@example.com')
        && ! str_contains($r['text'], 'bulk order'));
});

it('sends nothing to Slack when no webhook is saved or it is not a Slack address', function () {
    Mail::fake();
    Http::fake();
    $issue = OrderIssue::create(['reference' => 'IS-TEST', 'contact_name' => 'Ada', 'contact_email' => 'ada@example.com', 'kind' => 'enquiry',
        'channel' => OrderIssue::CHANNEL_WEBSITE, 'status' => OrderIssue::STATUS_NEW, 'description' => 'x', 'reported_at' => now(), 'due_at' => now()->addDay(), 'item_instruction' => 'none']);

    \App\Services\Asha\SlackAlert::send($issue);
    Setting::put('asha_slack_webhook', 'https://example.com/hook');
    \App\Services\Asha\SlackAlert::send($issue);

    Http::assertNothingSent();
});

<?php

use App\Livewire\Admin\AnnouncementsPanel;
use App\Livewire\Store\CartDrawer;
use App\Models\Announcement;
use App\Livewire\Store\CartPage;
use App\Livewire\Store\Kitchen\CookWithWhatIHave;
use App\Livewire\Store\Kitchen\KitchenHome;
use App\Livewire\Store\ProductListing;
use App\Models\Country;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DemoCatalogSeeder;
use Livewire\Livewire;

beforeEach(fn () => $this->seed(DemoCatalogSeeder::class));

function fbVariation(string $slug): int
{
    return Product::where('slug', $slug)->firstOrFail()->defaultVariation->id;
}

// 1. Wholesale ---------------------------------------------------------------

test('nothing on the storefront mentions wholesale', function (string $url) {
    $this->get($url)->assertOk()->assertDontSee('Wholesale', escape: false)->assertDontSee('wholesale', escape: false);
})->with(['/', '/shop', '/about', '/kitchen', '/help', '/community']);

// 7. Help menu: pages open, Asha is switched off ---------------------------------

test('Delivery & pickup and FAQs open, from the Help menu and the footer', function () {
    $home = $this->get('/')->assertOk();
    $home->assertSee(route('delivery'), escape: false)->assertSee(route('faqs'), escape: false);

    $this->get(route('delivery'))->assertOk()->assertSee('Pickup in store')->assertSee('Opening hours');
    $this->get(route('faqs'))->assertOk()->assertSee('How do I place an order?');
});

test('the delivery page follows the delivery switch and the settings', function () {
    config(['shop.delivery.enabled' => false]);
    $this->get(route('delivery'))->assertSee('Local delivery is not available yet');

    Setting::put('delivery_enabled', true);
    config(['shop.delivery.fee_cents' => 799, 'shop.delivery.free_over_cents' => 4000]);
    $this->get(route('delivery'))->assertDontSee('not available yet')->assertSee('Delivery costs')->assertSee(money(799));
});

test('Asha is shown as coming soon and is not a link anywhere in the menus', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('Coming soon')
        ->and($html)->not->toMatch('/<a[^>]*href="#"[^>]*>\s*(Ask|Talk to) Asha/')
        ->and($html)->not->toMatch('/<a[^>]*>[^<]*Talk to Asha/');

    // The disabled entries are plain, labelled elements.
    expect($html)->toMatch('/aria-disabled="true"[^>]*>\s*Ask Asha/s')
        ->and($html)->toMatch('/aria-disabled="true"[^>]*>\s*Talk to Asha/s');
});

test('Ask Asha on a search with no results is not clickable', function () {
    $html = $this->get('/shop?q=zzzzqqqq')->assertOk()->getContent();

    expect($html)->toContain('Ask Asha')
        ->and($html)->not->toMatch('/<a[^>]*href="#"[^>]*>\s*Ask Asha/');
});

// 11. Home button ------------------------------------------------------------------

test('the main navigation starts with Home on every page', function (string $url) {
    $html = $this->get($url)->assertOk()->getContent();

    // First link inside the main navigation is Home, pointing at the homepage; Shop follows.
    expect($html)->toMatch('~aria-label="Main navigation"[^>]*>.{0,300}?<a href="'.preg_quote(route('home'), '~').'"[^>]*>.{0,300}?Home.{0,300}?</a>.{0,300}?<button[^>]*>.{0,300}?Shop~s');
})->with(['/', '/shop', '/about', '/kitchen', '/faqs']);

// 3. Announcement bar --------------------------------------------------------------

test('the announcement bar shows the loyalty message first, on every page', function (string $url) {
    $this->get($url)->assertOk()
        ->assertSeeInOrder([
            'Shop more, earn more! Get $3 in rewards for every $100 you spend.',
            'Your next grocery shop comes with a little something extra.',
            'Your favourite African and Caribbean groceries, with rewards to look forward to.',
            'Convenient grocery shopping, delivered to your door.',
        ], escape: false)
        ->assertSee(route('account.rewards'), escape: false);
})->with(['/', '/shop', '/kitchen', '/about', '/faqs']);

test('staff can add, link, order, deactivate and switch off announcements', function () {
    Announcement::query()->delete();
    Announcement::create(['message' => 'Free bags this weekend', 'link' => '/shop?sort=new', 'sort_order' => 1]);
    Announcement::create(['message' => 'Old message', 'is_active' => false, 'sort_order' => 2]);

    $this->get('/')->assertSee('Free bags this weekend')
        ->assertSee('/shop?sort=new', escape: false)
        ->assertDontSee('Old message');

    Setting::put('marquee_enabled', 'no');
    $this->get('/')->assertDontSee('Free bags this weekend')->assertDontSee('Announcements');
});

test('the announcements panel is on the Homepage Banners page and manages messages', function () {
    $admin = User::factory()->create(['is_admin' => true, 'role' => 'manager', 'email_verified_at' => now()]);
    Announcement::query()->delete();

    $this->actingAs($admin)->get('/admin/banners')->assertOk()->assertSee('Announcement ticker');

    Livewire::actingAs($admin)->test(AnnouncementsPanel::class)
        ->call('create')
        ->set('message', 'A brand new message')
        ->set('messageFr', 'Un nouveau message')
        ->set('link', '/shop')
        ->call('save')
        ->assertHasNoErrors();

    $this->get('/')->assertSee('A brand new message');
    app()->setLocale('fr');
    expect(Announcement::first()->localizedMessage())->toBe('Un nouveau message');
    app()->setLocale('en');

    $first = Announcement::first();
    $second = Announcement::create(['message' => 'Second one', 'sort_order' => 2]);
    Livewire::actingAs($admin)->test(AnnouncementsPanel::class)
        ->call('move', $second->id, -1)
        ->call('toggle', $first->id)
        ->call('confirmDelete', $second->id)->call('delete');

    expect($first->fresh()->is_active)->toBeFalse()->and(Announcement::find($second->id))->toBeNull();
});

test('announcements can be scheduled and the link is checked', function () {
    $admin = User::factory()->create(['is_admin' => true, 'role' => 'manager', 'email_verified_at' => now()]);
    Announcement::query()->delete();
    Announcement::create(['message' => 'Starts later', 'starts_at' => now()->addDay(), 'sort_order' => 1]);
    Announcement::create(['message' => 'Already ended', 'ends_at' => now()->subDay(), 'sort_order' => 2]);

    $this->get('/')->assertDontSee('Starts later')->assertDontSee('Already ended');

    Livewire::actingAs($admin)->test(AnnouncementsPanel::class)
        ->call('create')->set('message', 'Bad link')->set('link', 'javascript:alert(1)')
        ->call('save')->assertHasErrors(['link']);
});

// 13. Shop filters -----------------------------------------------------------------

test('the country filter lists all five countries, even those with no products yet', function () {
    foreach (['Ghana' => 'GH', 'Cameroon' => 'CM', 'Jamaica' => 'JM', 'Sudan' => 'SD'] as $name => $code) {
        Country::firstOrCreate(['slug' => str($name)->slug()->toString()], ['name' => $name, 'code' => $code]);
    }
    Product::query()->update(['country_id' => Country::where('slug', 'nigeria')->value('id')]);

    $this->get('/shop')->assertOk()->assertSeeInOrder(['Nigeria', 'Ghana', 'Cameroon', 'Sudan'])->assertSee('Jamaica');
});

test('the low stock filter finds products at or under the threshold, in stock only', function () {
    Setting::put('low_stock_threshold', 5);

    $low = Product::where('slug', 'indomie')->firstOrFail();
    $low->defaultVariation->update(['stock_quantity' => 3]);
    $out = Product::where('slug', 'fresh-okra')->firstOrFail();
    $out->defaultVariation->update(['stock_quantity' => 0]);
    $plenty = Product::where('slug', 'dried-hibiscus-petals')->firstOrFail();
    $plenty->defaultVariation->update(['stock_quantity' => 80]);

    $this->get('/shop')->assertSee('Low stock');

    $names = fn ($component) => $component->viewData('products')->pluck('slug')->all();

    $low = Livewire::test(ProductListing::class)->set('availability', 'low-stock');
    expect($names($low))->toContain('indomie')->not->toContain('fresh-okra')->not->toContain('dried-hibiscus-petals');

    $in = Livewire::test(ProductListing::class)->set('availability', 'in-stock');
    expect($names($in))->toContain('indomie')->toContain('dried-hibiscus-petals')->not->toContain('fresh-okra');

    $outOf = Livewire::test(ProductListing::class)->set('availability', 'out-of-stock');
    expect($names($outOf))->toContain('fresh-okra')->not->toContain('indomie');
});

test('Clear filters is in reach on a phone: beside the filter toggle once a filter is on', function () {
    $off = Livewire::test(ProductListing::class)->html();
    // Nothing to clear yet: only the in-panel button exists.
    expect(substr_count($off, 'wire:click="clearFilters"'))->toBe(1);

    // With a filter on: phone button beside the toggle, desktop title-row button, desktop button beside the results, and the in-panel button.
    $on = Livewire::test(ProductListing::class)->set('availability', 'low-stock')->html();
    expect(substr_count($on, 'wire:click="clearFilters"'))->toBe(4)
        ->and($on)->toContain('sticky bottom-0');

    Livewire::test(ProductListing::class)->set('availability', 'low-stock')->call('clearFilters')->assertSet('availability', '');
});

// 12. Recipes by country --------------------------------------------------------------

function fbRecipe(string $name, ?Country $country, string $status = 'approved'): Recipe
{
    return Recipe::create([
        'name' => $name, 'title' => $name, 'slug' => str($name)->slug()->toString(), 'status' => $status,
        'cuisine' => 'nigerian', 'country_id' => $country?->id, 'steps' => '1. Cook.', 'base_servings' => 4,
    ]);
}

test('Kitchen & Recipes is organised by country, not by meal', function () {
    $this->get('/kitchen')->assertOk()
        ->assertSeeInOrder(['All Recipes', 'Nigeria', 'Ghana', 'Cameroon', 'Jamaica', 'Sudan'])
        ->assertDontSee('Breakfast Recipe')->assertDontSee('Lunch Recipe')->assertDontSee('Dinner Recipe');
});

test('each country tab shows that country’s recipes, and All Recipes shows everything', function () {
    $ng = Country::firstOrCreate(['slug' => 'nigeria'], ['name' => 'Nigeria', 'code' => 'NG']);
    $gh = Country::firstOrCreate(['slug' => 'ghana'], ['name' => 'Ghana', 'code' => 'GH']);
    fbRecipe('Jollof Test', $ng);
    fbRecipe('Waakye Test', $gh);
    fbRecipe('Regional Test', null);
    fbRecipe('Hidden Draft Test', $gh, 'draft');

    $all = Livewire::test(KitchenHome::class);
    expect($all->viewData('recipes')->pluck('name')->all())->toContain('Jollof Test', 'Waakye Test', 'Regional Test')->not->toContain('Hidden Draft Test');

    $nigeria = Livewire::test(KitchenHome::class)->call('setCountry', 'nigeria');
    expect($nigeria->viewData('recipes')->pluck('name')->all())->toBe(['Jollof Test']);

    $ghana = Livewire::test(KitchenHome::class)->call('setCountry', 'ghana');
    expect($ghana->viewData('recipes')->pluck('name')->all())->toBe(['Waakye Test']);

    Livewire::test(KitchenHome::class)->call('setCountry', 'sudan')->assertSee('No Sudan recipes yet.');
});

test('a country tab can be opened straight from a link', function () {
    $ng = Country::firstOrCreate(['slug' => 'nigeria'], ['name' => 'Nigeria', 'code' => 'NG']);
    $gh = Country::firstOrCreate(['slug' => 'ghana'], ['name' => 'Ghana', 'code' => 'GH']);
    fbRecipe('Jollof Test', $ng);
    fbRecipe('Waakye Test', $gh);

    // (The Discover menu also lists recipes, so check the recipe grid itself.)
    $this->get('/kitchen?country=ghana')->assertOk();
    $grid = Livewire::withQueryParams(['country' => 'ghana'])->test(KitchenHome::class);
    expect($grid->viewData('recipes')->pluck('name')->all())->toBe(['Waakye Test']);
});

test('a country page address opens the same tab', function () {
    $ng = Country::firstOrCreate(['slug' => 'nigeria'], ['name' => 'Nigeria', 'code' => 'NG']);
    $gh = Country::firstOrCreate(['slug' => 'ghana'], ['name' => 'Ghana', 'code' => 'GH']);
    fbRecipe('Jollof Test', $ng);
    fbRecipe('Waakye Test', $gh);

    $this->get('/kitchen/country/nigeria')->assertOk()->assertSee('Nigeria');
    $grid = Livewire::test(KitchenHome::class, ['country' => 'nigeria']);
    expect($grid->viewData('recipes')->pluck('name')->all())->toBe(['Jollof Test']);
});

// 5. Cook With What I Have ----------------------------------------------------------

test('the pantry page lets shoppers pick from everything we stock, not only from published recipes', function () {
    $rice = Ingredient::create(['name' => 'Long Grain Rice', 'slug' => 'long-grain-rice', 'status' => 'active', 'is_pantry_staple' => false]);
    $recipe = fbRecipe('Rice Dish', null);
    RecipeIngredient::create(['recipe_id' => $recipe->id, 'ingredient_id' => $rice->id, 'role' => 'required', 'people_per_pack' => 4, 'sort_order' => 0]);
    $indomie = Product::where('slug', 'indomie')->firstOrFail();

    $page = Livewire::test(CookWithWhatIHave::class);

    // Searching finds store products no recipe uses, whatever the capitals typed.
    $page->set('search', 'INDOMIE')->assertSee($indomie->name)->assertSee('In our store');
    expect($page->viewData('productResults')->pluck('id'))->toContain($indomie->id);

    // Such a product is kept in the pantry even though no recipe knows it yet.
    $page->call('addProduct', $indomie->id)
        ->assertSet('pantryProductIds', [$indomie->id])->assertSet('pantryIngredientIds', [])
        ->assertSee('We do not have a recipe that uses some of these yet')->assertSee('No matching recipes found');

    // An ingredient that is linked to a product (or named in it) is used for matching recipes.
    $rice->options()->create(['product_variation_id' => fbVariation('indomie'), 'rank' => 1, 'pack_factor' => 1]);
    $page->call('clearAll')->call('addProduct', $indomie->id)->assertSet('pantryIngredientIds', [$rice->id]);
    expect($page->viewData('matches')->pluck('recipe.name')->all())->toContain('Rice Dish');

    // Typed ingredients still work, and a search with no answer says so.
    $page->call('clearAll')->set('search', 'long grain')->assertSee('Long Grain Rice')
        ->call('addIngredient', $rice->id)->assertSet('pantryIngredientIds', [$rice->id]);
    $page->set('search', 'nothinglikethis')->assertSee('Nothing in our store or ingredient list');
});

test('the pantry quick picks come from the store, even when no recipe is published', function () {
    Product::where('slug', 'indomie')->update(['bestseller_rank' => 1]);

    $picks = Livewire::test(CookWithWhatIHave::class)->viewData('quickPantry');

    expect($picks->pluck('label')->all())->toContain(Product::where('slug', 'indomie')->value('name'));
});

test('a product whose name contains a recipe ingredient is matched to it', function () {
    $ingredient = Ingredient::create(['name' => 'Indomie', 'slug' => 'indomie', 'status' => 'active', 'is_pantry_staple' => false]);
    $product = Product::where('slug', 'indomie')->firstOrFail();

    Livewire::test(CookWithWhatIHave::class)->call('addProduct', $product->id)->assertSet('pantryIngredientIds', [$ingredient->id]);
});

test('with nothing published the pantry page says so instead of looking broken', function () {
    Livewire::test(CookWithWhatIHave::class)->assertSee('Our recipes are being added');
});

// 14. Wishlist from the basket ----------------------------------------------------------

test('a signed-in shopper can save a basket item to the wishlist, and it stays there', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $product = Product::where('slug', 'indomie')->firstOrFail();

    $this->actingAs($user);
    \App\Support\Cart::class;
    app(\App\Support\Cart::class)->add(fbVariation('indomie'));

    Livewire::test(CartDrawer::class)
        ->assertSee('Add to wishlist')
        ->call('toggleWishlist', fbVariation('indomie'))
        ->assertSee('Saved to wishlist');

    expect($user->wishlist()->pluck('products.id')->all())->toBe([$product->id]);

    // Still there after coming back, and on the wishlist page.
    $this->get(route('account.wishlist'))->assertOk()->assertSee('Indomie');

    // The basket page works the same way, and a second tap un-saves.
    Livewire::test(CartPage::class)->assertSee('Saved to wishlist')
        ->call('toggleWishlist', fbVariation('indomie'))
        ->assertSee('Add to wishlist');
    expect($user->wishlist()->count())->toBe(0);
});

test('saving to the wishlist does not remove the item from the basket', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $this->actingAs($user);
    app(\App\Support\Cart::class)->add(fbVariation('indomie'));

    Livewire::test(CartDrawer::class)->call('toggleWishlist', fbVariation('indomie'));

    expect(app(\App\Support\Cart::class)->count())->toBe(1);
});

test('a guest is asked to sign in, and the chosen product is saved once they do', function () {
    app(\App\Support\Cart::class)->add(fbVariation('indomie'));
    $product = Product::where('slug', 'indomie')->firstOrFail();

    Livewire::test(CartDrawer::class)
        ->call('toggleWishlist', fbVariation('indomie'))
        ->assertDispatched('sign-in-open');

    expect(session('wishlist.pending'))->toBe($product->id);

    // They sign in (the code step is covered by AccountTest); the pending product is saved.
    $user = User::factory()->create(['email_verified_at' => now()]);
    $component = Livewire::test(\App\Livewire\Store\SignIn::class);
    $method = new ReflectionMethod($component->instance(), 'signIn');
    $method->setAccessible(true);
    $method->invoke($component->instance(), $user);

    expect($user->wishlist()->pluck('products.id')->all())->toBe([$product->id])
        ->and(session('wishlist.pending'))->toBeNull();
});

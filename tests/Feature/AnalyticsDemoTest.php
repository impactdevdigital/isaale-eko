<?php

use App\Livewire\Admin\AnalyticsDashboard;
use App\Models\AnalyticsEvent;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use Livewire\Livewire;

function demoCatalogue(): void
{
    foreach (['Ground Egusi' => 899, 'Green Plantain' => 349, 'Red Palm Oil' => 1299] as $name => $price) {
        $product = Product::create(['name' => $name, 'slug' => str($name)->slug(), 'is_active' => true]);
        ProductVariation::create(['product_id' => $product->id, 'name' => 'Pack', 'price_cents' => $price, 'stock_quantity' => 20]);
    }
}

test('the demo command fills the Analytics screen, tags its rows, and can remove them again', function () {
    demoCatalogue();
    AnalyticsEvent::create(['name' => 'page_view', 'session_id' => 'real-visitor', 'properties' => ['path' => '/']]);

    $this->artisan('analytics:demo', ['--days' => 20])->assertSuccessful();

    expect(AnalyticsEvent::where('name', 'purchase')->count())->toBeGreaterThan(5)
        ->and(AnalyticsEvent::where('name', 'add_to_cart')->count())->toBeGreaterThan(AnalyticsEvent::where('name', 'purchase')->count())
        ->and(AnalyticsEvent::where('name', 'begin_checkout')->count())->toBeGreaterThan(AnalyticsEvent::where('name', 'purchase')->count());

    $admin = User::factory()->create(['is_admin' => true, 'role' => 'manager', 'email_verified_at' => now()]);
    Livewire::actingAs($admin)->test(AnalyticsDashboard::class)->set('days', 30)
        ->assertSee('Orders completed')->assertSee('Added to basket')->assertSee('Recipe views');

    $this->artisan('analytics:demo', ['--clear' => true])->assertSuccessful();
    expect(AnalyticsEvent::where('session_id', 'like', 'demo-%')->count())->toBe(0)
        ->and(AnalyticsEvent::where('session_id', 'real-visitor')->count())->toBe(1);   // real data is untouched
});

test('the demo command refuses to run on production', function () {
    demoCatalogue();
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('analytics:demo')->assertFailed();
    expect(AnalyticsEvent::count())->toBe(0);
});

test('Google Analytics is switched on only in production', function () {
    $config = file_get_contents(base_path('config/services.php'));
    expect($config)->toContain("env('APP_ENV') === 'production' ? env('GA_MEASUREMENT_ID') : null");
    expect(config('services.google_analytics.measurement_id'))->toBeNull();   // the test environment is not production
});

test('the orders demo command adds marked orders and customers, removes only them, and refuses production', function () {
    demoCatalogue();
    $real = User::factory()->create();

    $this->artisan('orders:demo', ['--count' => 12])->assertSuccessful();
    expect(\App\Models\Order::where('number', 'like', 'DEMO-%')->count())->toBe(12)
        ->and(\App\Models\OrderItem::count())->toBeGreaterThan(11)
        ->and(\App\Models\Order::first()->statusEvents()->count())->toBeGreaterThan(0);

    $this->artisan('orders:demo', ['--clear' => true])->assertSuccessful();
    expect(\App\Models\Order::count())->toBe(0)->and(User::whereKey($real->id)->exists())->toBeTrue();

    app()->detectEnvironment(fn () => 'production');
    $this->artisan('orders:demo')->assertFailed();
});

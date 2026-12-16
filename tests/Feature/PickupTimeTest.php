<?php

use App\Livewire\Store\Checkout;
use App\Services\Checkout\PickupWindows;
use Carbon\CarbonImmutable;
use App\Models\StoreHour;

beforeEach(function () {
    StoreHour::updateOrCreate(['weekday' => 3], ['opens_at' => '09:00', 'closes_at' => '20:00', 'is_closed' => false]);
    // A Wednesday, open 09:00 to 20:00.
    $this->travelTo(CarbonImmutable::parse('2026-12-16 13:40', config('shop.timezone')));
});

it('never offers a pickup window that has already started', function () {
    $open = app(PickupWindows::class)->windowsFor(now(config('shop.timezone')))->where('available', true);

    expect($open->map(fn ($w) => $w['start']->format('H:i'))->values()->all())->toBe(['15:00', '17:00', '19:00']);
});

it('ends the last window at closing time', function () {
    expect(Checkout::windowLabel(CarbonImmutable::parse('2026-12-16 19:00', config('shop.timezone'))))
        ->toEndWith('19:00–20:00');
});

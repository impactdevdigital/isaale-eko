<?php

use App\Livewire\Store\Checkout;
use App\Models\Setting;
use App\Services\Checkout\PickupWindows;
use Carbon\CarbonImmutable;
use App\Models\StoreHour;

beforeEach(function () {
    StoreHour::updateOrCreate(['weekday' => 3], ['opens_at' => '09:00', 'closes_at' => '20:00', 'is_closed' => false]);
    // A Wednesday, open 09:00 to 20:00.
    $this->travelTo(CarbonImmutable::parse('2026-12-16 13:40', config('shop.timezone')));
});

it('offers slots at the interval set in the admin, none of them in the past', function (int $minutes, string $first, string $end) {
    Setting::put('pickup_step_minutes', $minutes);

    $slot = app(PickupWindows::class)->windowsFor(now(config('shop.timezone')))->first();

    expect([$slot['start']->format('H:i'), $slot['end']->format('H:i')])->toBe([$first, $end])
        ->and(Checkout::windowLabel($slot['start'], $slot['end']))->toEndWith("{$first}–{$end}");
})->with([[15, '14:15', '14:30'], [30, '14:30', '15:00'], [60, '15:00', '16:00']]);

it('ends the last slot at closing time', function () {
    Setting::put('pickup_step_minutes', 60);
    expect(Checkout::windowLabel(CarbonImmutable::parse('2026-12-16 19:30', config('shop.timezone'))))
        ->toEndWith('19:30–20:00');
});

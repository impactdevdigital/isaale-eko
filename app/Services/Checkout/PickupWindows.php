<?php

namespace App\Services\Checkout;

use App\Models\Order;
use App\Models\Setting;
use App\Services\Store\StoreHours;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Pickup slots offered at checkout, built from the store's opening hours and
 * the pickup settings in the admin. A slot can be chosen when it isn't at
 * capacity. Choosing one is not a reservation: it is checked again when the
 * order is placed.
 */
class PickupWindows
{
    public function __construct(private StoreHours $hours) {}

    /**
     * The days that can be booked, including closed days so the calendar reads naturally.
     *
     * @return Collection<int, array{date: CarbonImmutable, open: bool}>
     */
    public function days(?int $count = null): Collection
    {
        $count ??= max(1, (int) Setting::get('pickup_days_ahead', 7));
        $today = CarbonImmutable::now(config('shop.timezone'))->startOfDay();

        return collect(range(0, $count - 1))->map(function (int $offset) use ($today) {
            $date = $today->addDays($offset);

            return ['date' => $date, 'open' => $this->windowsFor($date)->contains('available', true)];
        });
    }

    /**
     * One window per pickup slot, as long as the gap set in Admin > Settings.
     * Times that have passed (or are too soon to prepare) aren't listed.
     *
     * @return Collection<int, array{start: CarbonImmutable, end: CarbonImmutable, available: bool}>
     */
    public function windowsFor(CarbonInterface $day): Collection
    {
        $opening = $this->hours->hoursFor($day);

        if (! $opening) {
            return collect();
        }

        $close = CarbonImmutable::instance($opening[1]);
        $minutes = self::minutes();

        return $this->hours->slotsFor($day)->map(function ($slot) use ($close, $minutes) {
            $start = CarbonImmutable::instance($slot);

            return ['start' => $start, 'end' => $start->addMinutes($minutes)->min($close), 'available' => ! $this->isFull($start)];
        })->values();
    }

    /** How long one pickup slot lasts. */
    public static function minutes(): int
    {
        return max(1, (int) Setting::get('pickup_step_minutes', 15));
    }

    /**
     * The window starting at this moment, if it can still be chosen.
     *
     * @return array{start: CarbonImmutable, end: CarbonImmutable, available: bool}|null
     */
    public function find(CarbonInterface $start): ?array
    {
        return $this->windowsFor($start->copy()->setTimezone(config('shop.timezone')))
            ->first(fn ($window) => $window['available'] && $window['start']->equalTo($start));
    }

    private function isFull(CarbonInterface $start): bool
    {
        return Order::where('fulfilment', 'pickup')
            ->where('status', '!=', Order::STATUS_PAYMENT_FAILED)
            ->where('pickup_starts_at', $start->copy()->utc())
            ->count() >= config('shop.pickup.window_capacity');
    }
}

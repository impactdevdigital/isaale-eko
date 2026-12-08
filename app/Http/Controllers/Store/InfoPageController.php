<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Setting;
use App\Models\StoreHour;
use App\Support\Delivery;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;

/**
 * The two Help pages: Delivery & pickup and FAQs. Every figure on them
 * (hours, fees, windows, contact) comes from the same settings the checkout
 * uses, so the pages never disagree with the shop.
 */
class InfoPageController extends Controller
{
    public function delivery(): View
    {
        $tz = config('shop.timezone', 'America/Moncton');

        // Monday first, Sunday last.
        $hours = StoreHour::all()
            ->sortBy(fn (StoreHour $h) => ($h->weekday + 6) % 7)
            ->map(fn (StoreHour $h) => [
                'day' => __($h->weekdayName()),
                'today' => $h->weekday === now($tz)->dayOfWeek,
                'time' => $h->is_closed || ! $h->opens_at || ! $h->closes_at
                    ? __('Closed')
                    : Carbon::parse($h->opens_at)->format('g:i A').' – '.Carbon::parse($h->closes_at)->format('g:i A'),
            ])
            ->values();

        return view('store.delivery-pickup', $this->facts() + ['hours' => $hours]);
    }

    public function faqs(): View
    {
        $facts = $this->facts();

        return view('store.faqs', $facts + [
            'faqs' => Faq::listed()->get()->map(fn (Faq $f) => [$f->localizedQuestion(), $f->localizedAnswer($facts)]),
        ]);
    }

    /** @return array<string, mixed> */
    private function facts(): array
    {
        return [
            'location' => config('shop.pickup.location', 'Saint John, NB, Canada'),
            'deliveryOn' => Delivery::enabled(),
            'deliveryFee' => money((int) config('shop.delivery.fee_cents')),
            'freeOver' => money((int) config('shop.delivery.free_over_cents')),
            'areas' => collect(config('shop.delivery.postal_prefixes'))->implode(', '),
            'pickupLead' => (int) Setting::get('pickup_lead_minutes', 30),
            'subWindow' => (int) Setting::get('substitution_response_minutes', 15),
            'perishableHours' => (int) Setting::get('issue_window_perishable_hours', 24),
            'supportEmail' => Setting::get('support_email', 'support@isaleeeko.com'),
            'supportPhone' => Setting::get('support_phone'),
        ];
    }
}

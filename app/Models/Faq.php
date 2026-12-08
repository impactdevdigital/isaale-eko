<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $guarded = [];

    protected $casts = [
        'sort_order' => 'integer',
        'is_listed' => 'boolean',
    ];

    /** Tokens an answer may contain, shown as a hint in the admin editor. */
    public const TOKENS = [
        '{pickup_minutes}', '{substitution_minutes}', '{perishable_hours}', '{support_email}', '{support_phone}',
        '{location}', '{delivery_fee}', '{free_over}', '{delivery_areas}', '{delivery_status}',
    ];

    public function scopeListed(Builder $query): Builder
    {
        return $query->where('is_listed', true)->orderBy('sort_order')->orderBy('id');
    }

    public function localizedQuestion(): string
    {
        return $this->pick('question');
    }

    /** The answer in the shopper's language, with live store figures filled in. */
    public function localizedAnswer(array $facts): string
    {
        $values = [
            '{pickup_minutes}' => (string) $facts['pickupLead'],
            '{substitution_minutes}' => (string) $facts['subWindow'],
            '{perishable_hours}' => (string) $facts['perishableHours'],
            '{support_email}' => (string) $facts['supportEmail'],
            '{support_phone}' => $facts['supportPhone'] ?: __('the store'),
            '{location}' => (string) $facts['location'],
            '{delivery_fee}' => (string) $facts['deliveryFee'],
            '{free_over}' => (string) $facts['freeOver'],
            '{delivery_areas}' => (string) $facts['areas'],
            '{delivery_status}' => $facts['deliveryOn']
                ? __('Yes, to addresses in these postal areas: :areas. Delivery costs :fee, and is free when your order is :amount or more.', ['areas' => $facts['areas'], 'fee' => $facts['deliveryFee'], 'amount' => $facts['freeOver']])
                : __('Local delivery is not available yet. Choose Pickup at checkout and collect your order at :location.', ['location' => $facts['location']]),
        ];

        return strtr($this->pick('answer'), $values);
    }

    private function pick(string $field): string
    {
        if (app()->getLocale() !== config('locales.default', 'en') && filled($this->{$field.'_fr'})) {
            return $this->{$field.'_fr'};
        }

        return (string) $this->{$field};
    }
}

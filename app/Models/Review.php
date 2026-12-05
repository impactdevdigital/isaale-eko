<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A customer review for the homepage slideshow. Staff edit them in
 * Admin → Customer Reviews.
 */
class Review extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeShown(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** The French quote on the French site when there is one. */
    public function localizedQuote(): string
    {
        return app()->getLocale() === 'fr' && filled($this->quote_fr) ? $this->quote_fr : $this->quote;
    }
}

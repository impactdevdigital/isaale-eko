<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** One message in the announcement ticker. */
class Announcement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    /** Messages that should show on the store right now, in order. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->orderBy('sort_order')->orderBy('id');
    }

    public function isLive(): bool
    {
        return $this->is_active
            && (! $this->starts_at || $this->starts_at->isPast())
            && (! $this->ends_at || $this->ends_at->isFuture());
    }

    public function state(): string
    {
        return match (true) {
            ! $this->is_active => 'Hidden',
            $this->ends_at && ! $this->ends_at->isFuture() => 'Ended',
            $this->starts_at && $this->starts_at->isFuture() => 'Scheduled',
            default => 'Live',
        };
    }

    /** The text in the shopper's language (French when one was written). */
    public function localizedMessage(): string
    {
        if (app()->getLocale() !== config('locales.default', 'en') && filled($this->message_fr)) {
            return $this->message_fr;
        }

        return __($this->message);
    }

    public function url(): ?string
    {
        $link = trim((string) $this->link);

        return $link === '' ? null : (str_starts_with($link, '/') ? url($link) : $link);
    }
}

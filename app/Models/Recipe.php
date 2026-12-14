<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recipe extends Model
{
    use HasTranslations;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_RETIRED = 'retired';

    protected $guarded = [];

    protected $casts = [
        'duration_minutes' => 'integer',
        'base_servings' => 'integer',
        'prep_minutes' => 'integer',
        'diet_tags' => 'array',
        'is_featured' => 'boolean',
        'sort_order' => 'integer',
        'approved_at' => 'datetime',
        'review_due_at' => 'date',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class)->orderBy('sort_order');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->withPivot('sort_order')->orderByPivot('sort_order');
    }

    /**
     * Products to show on a recipe card: the ones linked directly to the recipe, or else the
     * best product (in stock first, then by rank) for each ingredient the admin has linked.
     *
     * @return \Illuminate\Support\Collection<int, Product>
     */
    public function cardProducts(): \Illuminate\Support\Collection
    {
        if ($this->products->isNotEmpty()) {
            return $this->products;
        }

        $ids = $this->ingredients()
            ->with('ingredient.options.variation.product')
            ->orderBy('sort_order')->get()
            ->map(function ($ri) {
                $options = $ri->ingredient?->options->filter(fn ($o) => $o->variation?->product);

                return ($options?->first(fn ($o) => $o->variation->isOrderable()) ?? $options?->first())?->variation?->product_id;
            })
            ->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return Product::forCard()->whereIn('id', $ids)->get()->sortBy(fn ($p) => $ids->search($p->id))->values();
    }

    /** Food Stories and Brand Updates linked to this recipe. */
    public function stories(): BelongsToMany
    {
        return $this->belongsToMany(Story::class)->withPivot('sort_order');
    }

    public function mealCombos(): BelongsToMany
    {
        return $this->belongsToMany(MealCombo::class, 'meal_combo_recipes')->withPivot('sort_order');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * Resolves the primary title (falling back to legacy name if title is empty).
     */
    public function getTitleAttribute(?string $value): string
    {
        return $value ?: ($this->attributes['name'] ?? '');
    }

    /**
     * Resolves the intro text (falling back to tagline if intro is empty).
     */
    public function getIntroAttribute(?string $value): ?string
    {
        return $value ?: ($this->attributes['tagline'] ?? null);
    }

    /**
     * Text split into paragraphs on blank lines, so long descriptions can be shown as separate
     * paragraphs. A single line break inside a paragraph is kept.
     *
     * @return array<int, string>
     */
    public static function paragraphs(?string $text): array
    {
        return collect(preg_split('/\R\s*\R/', trim((string) $text)))
            ->map(fn ($p) => trim($p))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * "50 min" / "1 hr 10 min"
     */
    public function durationLabel(): ?string
    {
        $minutes = $this->duration_minutes ?? $this->prep_minutes;
        if (! $minutes) {
            return null;
        }

        $hours = intdiv($minutes, 60);
        $remainder = $minutes % 60;

        return trim(($hours ? "{$hours} hr " : '').($remainder ? "{$remainder} min" : ''));
    }

    /**
     * @return array<int, array{number: int, title: string, body: string}>
     */
    public function parsedSteps(): array
    {
        $lines = collect(explode("\n", (string) $this->steps))
            ->map(fn ($s) => trim($s))
            ->filter()
            ->values();

        $parsed = [];
        foreach ($lines as $i => $line) {
            $clean = preg_replace('/^\d+[\.\)]\s*/', '', $line);
            if (str_contains($clean, ':')) {
                [$title, $body] = explode(':', $clean, 2);
                $parsed[] = [
                    'number' => $i + 1,
                    'title' => trim($title),
                    'body' => trim($body),
                ];
            } else {
                $parts = explode('.', $clean, 2);
                $parsed[] = [
                    'number' => $i + 1,
                    'title' => trim($parts[0]),
                    'body' => isset($parts[1]) && trim($parts[1]) ? trim($parts[1]) . '.' : trim($parts[0]),
                ];
            }
        }

        return $parsed;
    }
}

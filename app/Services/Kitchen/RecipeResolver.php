<?php

namespace App\Services\Kitchen;

use App\Models\Recipe;
use App\Models\RecipeIngredient;

class RecipeResolver
{
    /**
     * One of each ingredient. $strategy: 'preferred' = best-ranked orderable option;
     * 'cheapest' = lowest price per standard pack.
     *
     * $chosen: ingredient id => variation id the customer picked ("choose another size").
     * A pick that is no longer linked or orderable is ignored.
     *
     * @param  array<int, int>  $chosen
     */
    public function resolve(Recipe $recipe, int $people, string $strategy = 'preferred', array $chosen = []): ResolvedRecipe
    {
        $maxPeople = (int) config('kitchen.max_people', 20);
        $people = max(1, min($people, $maxPeople));

        $recipe->loadMissing('ingredients.ingredient.options.variation.product');

        $lines = $recipe->ingredients->map(function (RecipeIngredient $ri) use ($strategy, $chosen) {
            $ing = $ri->ingredient;
            if (! $ing || $ing->is_pantry_staple) {
                return null; // shown as "you probably have this"
            }

            $linked = $ing->options->filter(fn ($o) => $o->variation)->sortBy('rank')->values();
            $choices = $linked->map(fn ($o) => $o->variation)->unique('id')->values();

            $options = $linked->filter(fn ($o) => $o->variation->isOrderable()
                && ($o->variation->product ? (bool) $o->variation->product->is_active : true));

            $pick = isset($chosen[$ing->id]) ? $options->first(fn ($o) => $o->product_variation_id === (int) $chosen[$ing->id]) : null;
            $pick ??= $strategy === 'cheapest'
                ? $options->sortBy(fn ($o) => $o->variation->price_cents / max(0.01, (float) $o->pack_factor))->first()
                : $options->first();

            if (! $pick) {
                return new ResolvedLine($ing, $ri->role, null, 0, 0, $choices->all());
            }

            return new ResolvedLine($ing, $ri->role, $pick->variation, 1, $pick->variation->price_cents, $choices->all());
        })->filter()->values();

        return new ResolvedRecipe($recipe, $people, $lines);
    }
}

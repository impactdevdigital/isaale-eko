<?php

namespace App\Services\Kitchen;

use App\Models\Recipe;

class RecipeValidator
{
    /**
     * @return string[] An empty list means "good to approve".
     */
    public function problems(Recipe $r): array
    {
        $r->loadMissing('ingredients.ingredient.options');
        $p = [];

        if (blank($r->steps)) {
            $p[] = 'The recipe has no steps.';
        }

        $cuisines = config('kitchen.cuisines', []);
        if (! array_key_exists($r->cuisine, $cuisines)) {
            $p[] = 'Choose a valid cuisine from the list.';
        }

        if ($r->ingredients->where('role', 'required')->isEmpty()) {
            $p[] = 'Add at least one required ingredient.';
        }

        // Linking an ingredient to store products is optional: a recipe can go live for its
        // cultural and editorial value, and links can be added later, even once it is published.

        return $p;
    }
}

<?php

namespace App\Livewire\Store\Kitchen;

use App\Models\Country;
use App\Models\MealCombo;
use App\Models\Recipe;
use App\Models\Story;
use App\Services\Kitchen\RecipeResolver;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Kitchen & Recipes. Recipes are grouped by country: "All Recipes" plus one
 * tab per listed country. A recipe appears under the country chosen as its
 * Origin Country in Admin > Recipes.
 */
#[Layout('layouts.store')]
#[Title('Ìsalèè Kitchen & Authentic Recipes')]
class KitchenHome extends Component
{
    /** Tab order the client asked for; any other listed country follows. */
    public const COUNTRY_ORDER = ['nigeria', 'ghana', 'cameroon', 'jamaica', 'sudan'];

    #[Url(as: 'country')]
    public string $country = '';

    #[Url]
    public string $search = '';

    public function mount(string $country = ''): void
    {
        // /kitchen/country/{country} lands on the same tab as /kitchen?country=
        $this->country = $country !== '' ? $country : $this->country;
    }

    public function setCountry(string $slug): void
    {
        $this->country = $this->country === $slug ? '' : $slug;
    }

    /** @return \Illuminate\Support\Collection<int, Country> */
    private function tabs()
    {
        return Country::listed()->get()
            ->sortBy(fn (Country $c) => [array_search($c->slug, self::COUNTRY_ORDER, true) === false ? 99 : array_search($c->slug, self::COUNTRY_ORDER, true), $c->sort_order])
            ->values();
    }

    public function render(RecipeResolver $resolver)
    {
        $tabs = $this->tabs();
        $selected = $tabs->firstWhere('slug', $this->country);

        $recipes = Recipe::approved()
            ->with(['country', 'ingredients.ingredient.options.variation'])
            ->when($selected, fn ($q) => $q->where('country_id', $selected->id))
            ->when($this->country !== '' && ! $selected, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($this->search, function ($q) {
                $term = trim($this->search);
                $q->where(fn ($sub) => $sub->where('name', 'like', "%{$term}%")
                    ->orWhere('title', 'like', "%{$term}%")
                    ->orWhere('intro', 'like', "%{$term}%")
                    ->orWhere('tagline', 'like', "%{$term}%"));
            })
            ->orderBy('is_featured', 'desc')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $combos = MealCombo::with(['recipes' => fn ($q) => $q->approved()->with('country')])
            ->where('status', 'active')
            ->take(4)
            ->get();

        // Precompute cost preview for 4 people
        $costPreviews = [];
        foreach ($recipes as $recipe) {
            $costPreviews[$recipe->id] = $resolver->resolve($recipe, 4)->totalCents();
        }

        return view('livewire.store.kitchen.kitchen-home', [
            'recipes' => $recipes,
            'combos' => $combos,
            'tabs' => $tabs,
            'selectedCountry' => $selected,
            'costPreviews' => $costPreviews,
            'foodStories' => Story::published()->ofType(Story::TYPE_FOOD)->latest('published_at')->take(2)->get(),
        ]);
    }
}

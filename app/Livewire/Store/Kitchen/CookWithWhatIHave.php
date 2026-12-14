<?php

namespace App\Livewire\Store\Kitchen;

use App\Actions\Kitchen\AddRecipeToCart;
use App\Models\Ingredient;
use App\Models\IngredientProduct;
use App\Models\Product;
use App\Models\Recipe;
use App\Services\Kitchen\IngredientSearch;
use App\Services\Kitchen\PantryMatcher;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Cook with what I have". The shopper picks what is in their kitchen from everything the store
 * stocks (and from the ingredient list), not only from what published recipes happen to use.
 * A product that no recipe knows about yet is still kept in their pantry; it simply cannot match
 * a recipe until staff add one that uses it.
 */
#[Layout('layouts.store')]
#[Title('Cook With What I Have — Pantry Matcher')]
class CookWithWhatIHave extends Component
{
    /** @var int[] Ingredient IDs the customer has */
    public array $pantryIngredientIds = [];

    /** @var int[] Store products the customer has that no ingredient is linked to yet */
    public array $pantryProductIds = [];

    public string $search = '';

    public int $people = 4;

    public function mount(): void
    {
        // Pre-select popular ingredients if passed in query string
        if (request()->has('ingredients')) {
            $slugs = explode(',', (string) request('ingredients'));
            $this->pantryIngredientIds = Ingredient::whereIn('slug', $slugs)->pluck('id')->toArray();
        }
    }

    public function addIngredient(int $id): void
    {
        if (! in_array($id, $this->pantryIngredientIds, true)) {
            $this->pantryIngredientIds[] = $id;
        }
        $this->search = '';
    }

    public function removeIngredient(int $id): void
    {
        $this->pantryIngredientIds = array_values(array_filter($this->pantryIngredientIds, fn ($i) => $i !== $id));
    }

    /** Add something the store stocks. If a recipe ingredient is linked to it, that ingredient is used. */
    public function addProduct(int $productId): void
    {
        $product = Product::active()->find($productId);
        if (! $product) {
            return;
        }

        $ingredientIds = $this->ingredientIdsFor($product);

        if ($ingredientIds) {
            foreach ($ingredientIds as $id) {
                $this->addIngredient($id);
            }
        } elseif (! in_array($product->id, $this->pantryProductIds, true)) {
            $this->pantryProductIds[] = $product->id;
        }

        $this->search = '';
    }

    public function removeProduct(int $id): void
    {
        $this->pantryProductIds = array_values(array_filter($this->pantryProductIds, fn ($i) => $i !== $id));
    }

    public function toggleQuick(string $slug): void
    {
        $ing = Ingredient::where('slug', $slug)->first();
        if ($ing) {
            if (in_array($ing->id, $this->pantryIngredientIds, true)) {
                $this->removeIngredient($ing->id);
            } else {
                $this->addIngredient($ing->id);
            }
        }
    }

    public function toggleQuickProduct(int $productId): void
    {
        if (in_array($productId, $this->pantryProductIds, true)) {
            $this->removeProduct($productId);
        } else {
            $this->addProduct($productId);
        }
    }

    public function clearAll(): void
    {
        $this->pantryIngredientIds = [];
        $this->pantryProductIds = [];
        $this->search = '';
    }

    public function addMissingToCart(int $recipeId, AddRecipeToCart $action): void
    {
        $recipe = Recipe::findOrFail($recipeId);

        // Find missing ingredient IDs for this recipe
        $requiredIngredients = $recipe->ingredients
            ->where('role', 'required')
            ->reject(fn ($ri) => ! $ri->ingredient || $ri->ingredient->is_pantry_staple)
            ->pluck('ingredient_id');

        $missingIds = $requiredIngredients->diff($this->pantryIngredientIds)->values()->toArray();

        $result = $action->handle(
            recipe: $recipe,
            people: $this->people,
            onlyIngredientIds: $missingIds,
            includeOptional: false
        );

        $this->dispatch('cart-updated', count: app(\App\Support\Cart::class)->count());

        $addedCount = count($result['added']);
        if ($addedCount > 0) {
            session()->flash('match_success', "Added {$addedCount} missing ingredients for {$recipe->title} to your basket!");
        } else {
            session()->flash('match_info', 'All required ingredients for this recipe are already in your pantry!');
        }
    }

    /**
     * Recipe ingredients that stand for this product: the ones staff linked to it, otherwise an
     * ingredient whose name is a whole word in the product's name ("Ogbono" in "Ogbono Seeds").
     *
     * @return int[]
     */
    private function ingredientIdsFor(Product $product): array
    {
        $linked = IngredientProduct::whereHas('variation', fn ($q) => $q->where('product_id', $product->id))
            ->pluck('ingredient_id')->unique()->values()->all();

        if ($linked) {
            return $linked;
        }

        return Ingredient::where('status', 'active')->where('is_pantry_staple', false)->get(['id', 'name'])
            ->filter(fn ($i) => mb_strlen($i->name) >= 3 && preg_match('/\b'.preg_quote($i->name, '/').'\b/iu', $product->name))
            ->pluck('id')->take(1)->all();
    }

    public function render(IngredientSearch $searcher, PantryMatcher $matcher)
    {
        $term = trim($this->search);

        $searchResults = strlen($term) >= 2
            ? $searcher->find($term, 8)->reject(fn ($i) => in_array($i->id, $this->pantryIngredientIds, true))
            : collect();

        // Everything we stock that matches, minus products already covered by a result above.
        $productResults = strlen($term) >= 2
            ? Product::active()->search($term)->orderBy('name')->limit(10)->get()
                ->reject(fn ($p) => in_array($p->id, $this->pantryProductIds, true))
                ->reject(fn ($p) => $searchResults->contains(fn ($i) => mb_strtolower($i->name) === mb_strtolower($p->name)))
                ->take(8)->values()
            : collect();

        $selectedIngredients = ! empty($this->pantryIngredientIds)
            ? Ingredient::whereIn('id', $this->pantryIngredientIds)->orderBy('name')->get()
            : collect();

        $selectedProducts = ! empty($this->pantryProductIds)
            ? Product::whereIn('id', $this->pantryProductIds)->orderBy('name')->get()
            : collect();

        $matches = ! empty($this->pantryIngredientIds)
            ? $matcher->match($this->pantryIngredientIds, $this->people, 0.25)
            : collect();

        // One-tap picks: ingredients we have store products for, then the store's best sellers.
        // Neither depends on which recipes are published.
        $quickIngredients = Ingredient::where('status', 'active')
            ->where('is_pantry_staple', false)
            ->whereHas('options')
            ->withCount(['recipeIngredients as recipe_uses' => fn ($q) => $q->whereHas('recipe', fn ($r) => $r->approved())])
            ->orderByDesc('recipe_uses')->orderBy('name')
            ->limit(12)->get()
            ->map(fn ($i) => ['type' => 'ingredient', 'key' => $i->slug, 'label' => $i->name, 'selected' => $selectedIngredients->contains('id', $i->id)]);

        $linkedProductIds = IngredientProduct::query()->join('product_variations', 'product_variations.id', '=', 'ingredient_products.product_variation_id')->pluck('product_variations.product_id');
        $quickProducts = Product::active()
            ->whereNotNull('bestseller_rank')
            ->whereNotIn('id', $linkedProductIds)
            ->orderBy('bestseller_rank')
            ->limit(max(0, 12 - $quickIngredients->count()))->get()
            ->map(fn ($p) => ['type' => 'product', 'key' => $p->id, 'label' => $p->name, 'selected' => in_array($p->id, $this->pantryProductIds, true)]);

        return view('livewire.store.kitchen.cook-with-what-i-have', [
            'searchResults' => $searchResults,
            'productResults' => $productResults,
            'selectedIngredients' => $selectedIngredients,
            'selectedProducts' => $selectedProducts,
            'matches' => $matches,
            'quickPantry' => $quickIngredients->concat($quickProducts)->values(),
            'cuisines' => config('kitchen.cuisines', []),
            'hasRecipes' => Recipe::approved()->exists(),
        ]);
    }
}

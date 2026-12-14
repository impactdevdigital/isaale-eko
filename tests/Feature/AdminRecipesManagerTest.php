<?php

namespace Tests\Feature;

use App\Livewire\Admin\RecipesManager;
use App\Models\Country;
use App\Models\Product;
use App\Models\Recipe;
use Livewire\Livewire;

function testCountry(string $name, string $code): Country
{
    return Country::firstOrCreate(
        ['slug' => str($name)->slug()->toString()],
        ['name' => $name, 'code' => $code]
    );
}

function testProduct(string $name, string $slug): Product
{
    return Product::firstOrCreate(
        ['slug' => $slug],
        ['name' => $name]
    );
}

test('admin recipes manager renders and lists recipes with ingredients', function () {
    $country = testCountry('Nigeria', 'NG');
    $recipe = Recipe::create([
        'name' => 'Suya Spiced Beef Skewers',
        'slug' => 'suya-beef-skewers',
        'tagline' => 'Fiery street food favourite',
        'country_id' => $country->id,
        'duration_minutes' => 35,
        'is_featured' => true,
    ]);

    Livewire::test(RecipesManager::class)
        ->assertStatus(200)
        ->assertSee('Kitchen Recipes')
        ->assertSee('Suya Spiced Beef Skewers')
        ->assertSee('Fiery street food favourite');
});

test('staff can search recipes and filter by country', function () {
    $country1 = testCountry('Nigeria', 'NG');
    $country2 = testCountry('Jamaica', 'JM');

    $recipe1 = Recipe::firstOrCreate(['slug' => 'fried-plantain-dodo'], [
        'name' => 'Dodo Fried Plantain',
        'country_id' => $country1->id,
        'duration_minutes' => 20,
    ]);

    $recipe2 = Recipe::firstOrCreate(['slug' => 'jerk-chicken-platter'], [
        'name' => 'Jerk Chicken Platter',
        'country_id' => $country2->id,
        'duration_minutes' => 60,
    ]);

    // Search by name
    Livewire::test(RecipesManager::class)
        ->set('search', 'Dodo')
        ->assertSee('Dodo Fried Plantain')
        ->assertDontSee('Jerk Chicken Platter');

    // Filter by country
    Livewire::test(RecipesManager::class)
        ->set('countryFilter', (string) $country2->id)
        ->assertSee('Jerk Chicken Platter')
        ->assertDontSee('Dodo Fried Plantain');
});

test('staff can toggle featured status on a recipe', function () {
    $recipe = Recipe::firstOrCreate(['slug' => 'test-waakye'], [
        'name' => 'Waakye Rice and Beans',
        'is_featured' => false,
    ]);

    Livewire::test(RecipesManager::class)
        ->call('toggleFeatured', $recipe->id)
        ->assertHasNoErrors();

    expect($recipe->fresh()->is_featured)->toBeTrue();

    Livewire::test(RecipesManager::class)
        ->call('toggleFeatured', $recipe->id)
        ->assertHasNoErrors();

    expect($recipe->fresh()->is_featured)->toBeFalse();
});

test('staff can create a recipe and bundle shelf products as ingredients', function () {
    $country = testCountry('Ghana', 'GH');
    $product1 = testProduct('Black Eyed Beans', 'beans-test-bundle');
    $product2 = testProduct('Palm Oil', 'oil-test-bundle');

    Livewire::test(RecipesManager::class)
        ->call('createRecipe')
        ->set('name', 'Red Red Bean Stew')
        ->set('slug', 'red-red-bean-stew')
        ->set('tagline', 'Sweet plantains and rich black-eyed peas')
        ->set('country_id', $country->id)
        ->set('duration_minutes', 40)
        ->set('is_featured', true)
        ->call('attachProduct', $product1->id)
        ->call('attachProduct', $product2->id)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('showEditModal', false);

    $created = Recipe::where('slug', 'red-red-bean-stew')->first();
    expect($created)->not->toBeNull();
    expect($created->name)->toBe('Red Red Bean Stew');
    expect($created->is_featured)->toBeTrue();
    expect($created->products)->toHaveCount(2);
    expect($created->products->pluck('id'))->toContain($product1->id, $product2->id);
});

test('staff can edit an existing recipe and remove an ingredient', function () {
    $product1 = testProduct('Pepper Soup Spice', 'pepper-soup-spice');
    $product2 = testProduct('Dried Fish', 'dried-fish-pkg');

    $recipe = Recipe::create([
        'name' => 'Pepper Soup Starter',
        'slug' => 'pepper-soup-starter',
        'duration_minutes' => 30,
    ]);
    $recipe->products()->attach([$product1->id, $product2->id]);

    Livewire::test(RecipesManager::class)
        ->call('editRecipe', $recipe->id)
        ->assertSet('name', 'Pepper Soup Starter')
        ->set('tagline', 'Updated spicy broth recipe')
        ->call('removeProduct', $product1->id)
        ->call('save')
        ->assertHasNoErrors();

    $fresh = $recipe->fresh();
    expect($fresh->tagline)->toBe('Updated spicy broth recipe');
    expect($fresh->products->pluck('id'))->not->toContain($product1->id);
    expect($fresh->products->pluck('id'))->toContain($product2->id);
});

test('staff can delete a recipe', function () {
    $recipe = Recipe::create([
        'name' => 'Recipe to Delete',
        'slug' => 'recipe-to-delete',
    ]);

    Livewire::test(RecipesManager::class)
        ->call('openDeleteModal', $recipe->id)
        ->assertSet('showDeleteModal', true)
        ->call('confirmDelete')
        ->assertSet('showDeleteModal', false);

    expect(Recipe::where('slug', 'recipe-to-delete')->exists())->toBeFalse();
});

test('staff can select photo from presets or upload an image file for a recipe', function () {
    \Illuminate\Support\Facades\Storage::fake('public');

    // 1. Preset selection
    Livewire::test(RecipesManager::class)
        ->call('createRecipe')
        ->set('name', 'Preset Test Jollof')
        ->call('selectPreset', 'images/store/recipes/jollof-rice.webp')
        ->assertSet('selectedPreset', 'images/store/recipes/jollof-rice.webp')
        ->assertSet('image', 'images/store/recipes/jollof-rice.webp')
        ->call('save')
        ->assertHasNoErrors();

    $presetRecipe = Recipe::where('name', 'Preset Test Jollof')->first();
    expect($presetRecipe)->not->toBeNull();
    expect($presetRecipe->image)->toBe('images/store/recipes/jollof-rice.webp');

    // 2. File upload
    $jpegBytes = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
    $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('banga-dish.jpg', $jpegBytes);

    Livewire::test(RecipesManager::class)
        ->call('createRecipe')
        ->set('name', 'Upload Test Banga')
        ->set('imageUpload', $file)
        ->call('save')
        ->assertHasNoErrors();

    $uploadedRecipe = Recipe::where('name', 'Upload Test Banga')->first();
    expect($uploadedRecipe)->not->toBeNull();
    expect($uploadedRecipe->image)->toContain('storage/recipes/uploads/recipe-upload-test-banga');
});

test('staff can toggle advanced settings in recipe modal', function () {
    Livewire::test(RecipesManager::class)
        ->call('createRecipe')
        ->assertSet('showAdvanced', false)
        ->call('toggleAdvanced')
        ->assertSet('showAdvanced', true)
        ->call('toggleAdvanced')
        ->assertSet('showAdvanced', false);
});

test('staff can manage culinary ingredients and link shelf variations', function () {
    $product = testProduct('Golden Sella Basmati', 'golden-sella-rice');
    $variation = \App\Models\ProductVariation::create([
        'product_id' => $product->id,
        'name' => '5kg Bag',
        'price_cents' => 1850,
        'stock_quantity' => 15,
    ]);

    Livewire::test(RecipesManager::class)
        ->call('setTab', 'ingredients')
        ->assertSet('tab', 'ingredients')
        ->call('createIngredient')
        ->set('ingredientName', 'Basmati Rice')
        ->set('ingredientAltNames', 'aromatic rice, sella')
        ->set('ingredientIsPantryStaple', false)
        ->call('saveIngredient')
        ->assertHasNoErrors()
        ->assertSet('showIngredientModal', false);

    $ing = \App\Models\Ingredient::where('slug', 'basmati-rice')->first();
    expect($ing)->not->toBeNull();
    expect($ing->alt_names)->toBe('aromatic rice, sella');

    // Link variation
    Livewire::test(RecipesManager::class)
        ->call('openManageOptions', $ing->id)
        ->assertSet('showOptionsModal', true)
        ->set('selectedVariationId', $variation->id)
        ->set('optionRank', 1)
        ->set('optionPackFactor', 2.0)
        ->call('addProductOption')
        ->assertHasNoErrors();

    $opt = \App\Models\IngredientProduct::where('ingredient_id', $ing->id)->first();
    expect($opt)->not->toBeNull();
    expect($opt->product_variation_id)->toBe($variation->id);
    expect((float) $opt->pack_factor)->toBe(2.0);
});

test('staff can define and remove curated substitutions', function () {
    $ing1 = \App\Models\Ingredient::create(['name' => 'Palm Oil', 'slug' => 'test-palm-oil', 'status' => 'active']);
    $ing2 = \App\Models\Ingredient::create(['name' => 'Groundnut Oil', 'slug' => 'test-groundnut-oil', 'status' => 'active']);

    Livewire::test(RecipesManager::class)
        ->call('setTab', 'substitutions')
        ->call('createSubstitution')
        ->set('subBaseIngredientId', $ing1->id)
        ->set('subSubstituteId', $ing2->id)
        ->set('subNote', 'Use equal amounts; imparts golden hue')
        ->call('saveSubstitution')
        ->assertHasNoErrors()
        ->assertSet('showSubstitutionModal', false);

    expect($ing1->substitutes)->toHaveCount(1);
    expect($ing1->substitutes->first()->id)->toBe($ing2->id);

    Livewire::test(RecipesManager::class)
        ->call('removeSubstitution', $ing1->id, $ing2->id)
        ->assertHasNoErrors();

    expect($ing1->fresh()->substitutes)->toHaveCount(0);
});

test('staff can approve a recipe when all validation rules pass', function () {
    $product = testProduct('Scotch Bonnet Peppers', 'fresh-peppers-bundle');
    $variation = \App\Models\ProductVariation::create([
        'product_id' => $product->id,
        'name' => 'Bowl',
        'price_cents' => 300,
        'stock_quantity' => 20,
    ]);
    $ing = \App\Models\Ingredient::create(['name' => 'Scotch Bonnet', 'slug' => 'scotch-bonnet-peppers', 'status' => 'active']);
    \App\Models\IngredientProduct::create(['ingredient_id' => $ing->id, 'product_variation_id' => $variation->id, 'rank' => 1, 'pack_factor' => 1]);

    $recipe = Recipe::create([
        'name' => 'Spicy Pepper Dip',
        'slug' => 'spicy-pepper-dip',
        'title' => 'Spicy Pepper Dip',
        'cuisine' => 'nigerian',
        'steps' => '1. Pound scotch bonnets. 2. Serve with roasted meat.',
        'base_servings' => 4,
        'status' => Recipe::STATUS_DRAFT,
    ]);

    \App\Models\RecipeIngredient::create([
        'recipe_id' => $recipe->id,
        'ingredient_id' => $ing->id,
        'role' => 'required',
        'people_per_pack' => 4,
    ]);

    Livewire::test(RecipesManager::class)
        ->call('approveRecipeAction', $recipe->id)
        ->assertHasNoErrors();

    expect($recipe->fresh()->status)->toBe(Recipe::STATUS_APPROVED);
    expect($recipe->fresh()->approved_at)->not->toBeNull();
});

test('staff can save explanatory description content on a recipe', function () {
    $recipe = Recipe::create([
        'name' => 'Banga Palm Nut Soup',
        'slug' => 'banga-palm-nut-soup',
        'title' => 'Banga Palm Nut Soup',
        'cuisine' => 'nigerian',
        'tagline' => 'Delta delicacy',
        'intro' => 'A rich palm nut extract soup from the Niger Delta.',
        'description' => 'Traditional Urhobo and Itsekiri soup prepared with fresh palm fruits, beletiete, and oburunbebe stick.',
        'steps' => '1. Extract palm oil juice. 2. Boil with traditional banga spices.',
        'base_servings' => 4,
        'status' => Recipe::STATUS_DRAFT,
    ]);

    Livewire::test(RecipesManager::class)
        ->call('editRecipe', $recipe->id)
        ->assertSet('description', 'Traditional Urhobo and Itsekiri soup prepared with fresh palm fruits, beletiete, and oburunbebe stick.')
        ->set('description', 'Updated rich cultural description with preparation details and serving suggestions.')
        ->call('saveRecipe')
        ->assertHasNoErrors();

    expect($recipe->fresh()->description)->toBe('Updated rich cultural description with preparation details and serving suggestions.');
});


// ---- Client feedback (December): linking ingredients, publishing, countries, photos ----

test('a new ingredient can be created and linked from inside the recipe form', function () {
    $component = Livewire::test(RecipesManager::class)
        ->call('createRecipe')
        ->set('name', 'Pepper Soup')
        ->set('ingredientSearchQuery', 'Goat Meat')
        ->assertSee('No ingredient with that name yet.')
        ->call('createAndAddIngredient')
        ->assertSet('ingredientSearchQuery', '');

    expect($component->get('recipeIngredients'))->toHaveCount(1)
        ->and($component->get('recipeIngredients.0.name'))->toBe('Goat Meat');

    $component->call('save')->assertHasNoErrors();

    $recipe = Recipe::where('name', 'Pepper Soup')->firstOrFail();
    expect($recipe->ingredients()->count())->toBe(1)
        ->and(\App\Models\Ingredient::where('name', 'Goat Meat')->exists())->toBeTrue();
});

test('renaming a recipe in the admin changes the title shoppers see', function () {
    $recipe = Recipe::create(['name' => 'Old Name', 'title' => 'Old Name', 'slug' => 'old-name', 'status' => 'approved', 'cuisine' => 'nigerian']);

    Livewire::test(RecipesManager::class)
        ->call('editRecipe', $recipe->id)
        ->set('name', 'Brand New Name')
        ->call('save')
        ->assertHasNoErrors();

    expect($recipe->fresh()->title)->toBe('Brand New Name')
        ->and($recipe->fresh()->status)->toBe('approved');

    $this->get('/kitchen')->assertSee('Brand New Name')->assertDontSee('Old Name');
});

test('save and publish puts a ready recipe on the website, and unpublish takes it off', function () {
    $ingredient = \App\Models\Ingredient::create(['name' => 'Salt', 'slug' => 'salt', 'status' => 'active', 'is_pantry_staple' => true]);

    $component = Livewire::test(RecipesManager::class)
        ->call('createRecipe')
        ->set('name', 'Plain Rice')
        ->set('cuisine', 'nigerian')
        ->set('steps', '1. Boil. 2. Serve.')
        ->call('addIngredientToRecipe', $ingredient->id)
        ->call('saveAndPublish');

    $recipe = Recipe::where('name', 'Plain Rice')->firstOrFail();
    expect($recipe->status)->toBe('approved');
    $this->get('/kitchen')->assertSee('Plain Rice');

    $component->call('unpublishRecipe', $recipe->id);
    expect($recipe->fresh()->status)->toBe('draft');
    $this->get('/kitchen')->assertDontSee('Plain Rice');
});

test('save and publish keeps a recipe as a draft and says why when it is not ready', function () {
    Livewire::test(RecipesManager::class)
        ->call('createRecipe')
        ->set('name', 'Empty Dish')
        ->call('saveAndPublish')
        ->assertSee('Saved as a draft, not live yet')
        ->assertSee('no steps');

    expect(Recipe::where('name', 'Empty Dish')->first()->status)->toBe('draft');
});

test('the origin country list offers every country, and a wider African and Caribbean list', function () {
    foreach (['Nigeria' => 'NG', 'Ghana' => 'GH', 'Cameroon' => 'CM', 'Jamaica' => 'JM', 'Sudan' => 'SD'] as $name => $code) {
        testCountry($name, $code);
    }
    // Not listed in the shop, but still a valid origin for a recipe.
    Country::create(['name' => 'Trinidad and Tobago', 'slug' => 'trinidad-and-tobago', 'code' => 'TT', 'is_listed' => false]);

    Livewire::test(RecipesManager::class)
        ->call('createRecipe')
        ->assertSee('Nigeria')->assertSee('Ghana')->assertSee('Cameroon')->assertSee('Jamaica')->assertSee('Sudan')
        ->assertSee('Trinidad and Tobago')
        ->assertSee('Another African or Caribbean country...')
        ->set('name', 'Injera')
        ->set('country_id', 'other')
        ->set('otherCountry', 'Ethiopia')
        ->call('save')
        ->assertHasNoErrors();

    $ethiopia = Country::where('slug', 'ethiopia')->first();
    expect($ethiopia)->not->toBeNull()
        ->and($ethiopia->is_listed)->toBeFalse()
        ->and(Recipe::where('name', 'Injera')->first()->country_id)->toBe($ethiopia->id);
});

test('choosing "another country" without picking one is refused', function () {
    Livewire::test(RecipesManager::class)
        ->call('createRecipe')
        ->set('name', 'Mystery')
        ->set('country_id', 'other')
        ->call('save')
        ->assertHasErrors('otherCountry');

    expect(Recipe::where('name', 'Mystery')->exists())->toBeFalse();
});

test('staff can upload a recipe photo, reuse it, replace it and delete it', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $jpeg = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');

    $component = Livewire::test(RecipesManager::class)
        ->call('createRecipe')
        ->set('name', 'Photo Dish')
        ->set('imageUpload', \Illuminate\Http\UploadedFile::fake()->createWithContent('one.jpg', $jpeg))
        ->call('save')
        ->assertHasNoErrors();

    $recipe = Recipe::where('name', 'Photo Dish')->firstOrFail();
    expect($recipe->image)->toStartWith('storage/recipes/uploads/');
    $first = $recipe->image;
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists(substr($first, 8));

    // The photo is listed in the library, and cannot be deleted while a recipe uses it.
    $component->call('editRecipe', $recipe->id)->assertSee('Your uploaded photos');
    $component->call('deleteUploaded', $first);
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists(substr($first, 8));

    // Replace with a second upload.
    $component->set('imageUpload', \Illuminate\Http\UploadedFile::fake()->createWithContent('two.jpg', $jpeg))->call('save')->assertHasNoErrors();
    $second = $recipe->fresh()->image;
    expect($second)->not->toBe($first);

    // The first is now unused, so it can be deleted.
    $component->call('editRecipe', $recipe->id)->call('deleteUploaded', $first);
    \Illuminate\Support\Facades\Storage::disk('public')->assertMissing(substr($first, 8));
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists(substr($second, 8));

    // Removing the photo from the recipe clears it.
    $component->call('editRecipe', $recipe->id)->call('removeImage')->call('save');
    expect($recipe->fresh()->image)->toBeNull();
});

test('the course chosen in the admin is sent to Google as the recipe category', function () {
    $recipe = Recipe::create([
        'name' => 'Pepper Soup', 'title' => 'Pepper Soup', 'slug' => 'pepper-soup', 'status' => 'approved',
        'steps' => "Boil the meat\nAdd the spice",
    ]);

    // Not set: the field is left out rather than guessed.
    $this->get('/kitchen/pepper-soup')->assertOk()->assertDontSee('recipeCategory', false);

    Livewire::test(RecipesManager::class)->call('editRecipe', $recipe->id)
        ->assertSee('Course (type of dish)')
        ->set('course', 'nonsense')->call('save')->assertHasErrors(['course'])
        ->set('course', 'soup')->call('save');

    expect($recipe->fresh()->course)->toBe('soup');
    $this->get('/kitchen/pepper-soup')->assertOk()->assertSee('"recipeCategory":"Soup and stew"', false);

    Livewire::test(RecipesManager::class)->call('editRecipe', $recipe->id)->set('course', '')->call('save');
    expect($recipe->fresh()->course)->toBeNull();
});

function unlinkedRecipe(array $overrides = []): Recipe
{
    $ing = \App\Models\Ingredient::create(['name' => 'Ogbono', 'slug' => 'ogbono-'.uniqid(), 'status' => 'active']);
    $recipe = Recipe::create($overrides + [
        'name' => 'Ogbono Soup', 'title' => 'Ogbono Soup', 'slug' => 'ogbono-soup', 'cuisine' => 'nigerian',
        'steps' => "1. Blend: Grind the ogbono.\n2. Cook: Simmer the soup.", 'base_servings' => 4,
        'prep_minutes' => 45, 'duration_minutes' => 45, 'status' => Recipe::STATUS_DRAFT,
    ]);
    \App\Models\RecipeIngredient::create(['recipe_id' => $recipe->id, 'ingredient_id' => $ing->id, 'role' => 'required', 'people_per_pack' => 4, 'note' => 'ground']);

    return $recipe;
}

test('a recipe can be published with no store products linked, and still lists its ingredients', function () {
    $recipe = unlinkedRecipe();

    Livewire::test(RecipesManager::class)->call('approveRecipeAction', $recipe->id);

    expect($recipe->fresh()->status)->toBe(Recipe::STATUS_APPROVED);
    $this->get('/kitchen/ogbono-soup')->assertOk()
        ->assertSee('Ogbono')->assertSee('ground')
        ->assertDontSee('Shop the ingredients');
});

test('links can be added to a published recipe without unpublishing it, and then the shop cards appear', function () {
    $recipe = unlinkedRecipe();
    Livewire::test(RecipesManager::class)->call('approveRecipeAction', $recipe->id);

    $product = testProduct('Ogbono Seeds', 'ogbono-seeds');
    $variation = \App\Models\ProductVariation::create(['product_id' => $product->id, 'name' => '200g', 'price_cents' => 650, 'stock_quantity' => 9]);
    $ingredient = $recipe->ingredients()->first()->ingredient;

    Livewire::test(RecipesManager::class)
        ->call('openManageOptions', $ingredient->id)
        ->set('variationSearchQuery', 'OGBONO')   // capitals do not matter
        ->assertSee('Ogbono Seeds')
        ->set('selectedVariationId', $variation->id)
        ->call('addProductOption')->assertHasNoErrors();

    expect($recipe->fresh()->status)->toBe(Recipe::STATUS_APPROVED);
    $this->get('/kitchen/ogbono-soup')->assertOk()->assertSee('Shop the ingredients')->assertSee('Ogbono Seeds');
});

test('the prep time edited in the admin is the one the website shows', function () {
    $recipe = unlinkedRecipe();
    $recipe->update(['prep_minutes' => 20, 'duration_minutes' => 45]); // the two had drifted apart
    Livewire::test(RecipesManager::class)->call('approveRecipeAction', $recipe->id);
    $this->get('/kitchen/ogbono-soup')->assertSee('45 min');

    Livewire::test(RecipesManager::class)->call('editRecipe', $recipe->id)
        ->assertSet('prep_minutes', 45)            // the editor shows what the site shows
        ->set('prep_minutes', 25)->call('save')->assertHasNoErrors();

    expect($recipe->fresh()->duration_minutes)->toBe(25)->and($recipe->fresh()->prep_minutes)->toBe(25);
    $this->get('/kitchen/ogbono-soup')->assertSee('25 min')->assertDontSee('45 min');
    $this->get('/kitchen')->assertSee('25 min');
});

test('a description written in several paragraphs is shown as separate paragraphs', function () {
    $recipe = unlinkedRecipe(['description' => "First paragraph about the soup.\n\nSecond paragraph about the story.\n\n\nThird <b>one</b>."]);
    Livewire::test(RecipesManager::class)->call('approveRecipeAction', $recipe->id);

    $html = $this->get('/kitchen/ogbono-soup')->assertOk()->getContent();
    expect($html)->toContain('<p>First paragraph about the soup.</p>')
        ->and($html)->toContain('<p>Second paragraph about the story.</p>')
        ->and($html)->toContain('<p>Third &lt;b&gt;one&lt;/b&gt;.</p>');
    expect(Recipe::paragraphs("A\n\nB"))->toBe(['A', 'B'])->and(Recipe::paragraphs(null))->toBe([]);
});

test('Google gets the real ingredient names in the recipe markup', function () {
    $recipe = unlinkedRecipe();
    Livewire::test(RecipesManager::class)->call('approveRecipeAction', $recipe->id);

    $this->get('/kitchen/ogbono-soup')->assertSee('"recipeIngredient":["Ogbono (ground)"]', false);
});

test('a recipe adds one of each ingredient, and a sold-out ingredient offers the other linked sizes', function () {
    $recipe = unlinkedRecipe(['base_servings' => 8]);
    Livewire::test(RecipesManager::class)->call('approveRecipeAction', $recipe->id);

    $product = testProduct('Ogbono Seeds', 'ogbono-seeds');
    $soldOut = \App\Models\ProductVariation::create(['product_id' => $product->id, 'name' => '200g', 'price_cents' => 650, 'stock_quantity' => 0]);
    $other = \App\Models\ProductVariation::create(['product_id' => $product->id, 'name' => '500g', 'price_cents' => 1450, 'stock_quantity' => 9]);
    $ingredient = $recipe->ingredients()->first()->ingredient;
    foreach ([[$soldOut, 1], [$other, 2]] as [$v, $rank]) {
        Livewire::test(RecipesManager::class)->call('openManageOptions', $ingredient->id)
            ->set('selectedVariationId', $v->id)->set('optionRank', $rank)->call('addProductOption');
    }

    // The first-ranked size is sold out, so the in-stock size is offered and the sold-out one is listed as such.
    $this->get('/kitchen/ogbono-soup')->assertOk()->assertSee('Choose another size')->assertSee('(out of stock)');

    $line = app(\App\Services\Kitchen\RecipeResolver::class)->resolve($recipe->fresh(), 8)->lines->first();
    expect($line->variation->id)->toBe($other->id)->and($line->quantity)->toBe(1)->and($line->choices)->toHaveCount(2);

    // Everything sold out: the card says so and still points at the linked sizes.
    $other->update(['stock_quantity' => 0]);
    $this->get('/kitchen/ogbono-soup')->assertOk()->assertSee('Out of stock')->assertSee('See other sizes');
});

test('choosing another size swaps what gets added, and adding shows a pop-up message', function () {
    $recipe = unlinkedRecipe(['base_servings' => 4]);
    Livewire::test(RecipesManager::class)->call('approveRecipeAction', $recipe->id);
    $product = testProduct('Ogbono Seeds', 'ogbono-seeds');
    $small = \App\Models\ProductVariation::create(['product_id' => $product->id, 'name' => '200g', 'price_cents' => 650, 'stock_quantity' => 9]);
    $big = \App\Models\ProductVariation::create(['product_id' => $product->id, 'name' => '500g', 'price_cents' => 1450, 'stock_quantity' => 9]);
    $ingredient = $recipe->ingredients()->first()->ingredient;
    foreach ([[$small, 1], [$big, 2]] as [$v, $rank]) {
        Livewire::test(RecipesManager::class)->call('openManageOptions', $ingredient->id)
            ->set('selectedVariationId', $v->id)->set('optionRank', $rank)->call('addProductOption');
    }

    Livewire::test(\App\Livewire\Store\Kitchen\RecipeDetail::class, ['recipe' => $recipe->fresh()])
        ->call('chooseVariation', $ingredient->id, $big->id)
        ->assertSet('chosen', [$ingredient->id => $big->id])
        ->call('addIngredientsToCart')
        ->assertDispatched('toast');

    $cart = app(\App\Support\Cart::class);
    expect($cart->quantity($big->id))->toBe(1)->and($cart->quantity($small->id))->toBe(0);
});

test('the cart drawer can remove the selected items', function () {
    $product = testProduct('Ogbono Seeds', 'ogbono-seeds');
    $a = \App\Models\ProductVariation::create(['product_id' => $product->id, 'name' => '200g', 'price_cents' => 650, 'stock_quantity' => 9]);
    $b = \App\Models\ProductVariation::create(['product_id' => $product->id, 'name' => '500g', 'price_cents' => 1450, 'stock_quantity' => 9]);
    $cart = app(\App\Support\Cart::class);
    $cart->add($a->id);
    $cart->add($b->id);
    $cart->toggle($b->id);   // unticked, so it stays

    Livewire::test(\App\Livewire\Store\CartDrawer::class)->assertSee('Remove selected')->call('removeSelected');

    expect($cart->quantity($a->id))->toBe(0)->and($cart->quantity($b->id))->toBe(1);
});

test('a featured recipe on the homepage shows the products linked through its ingredients', function () {
    $recipe = unlinkedRecipe();
    $recipe->update(['is_featured' => true, 'image' => 'images/recipe.jpg']);
    Livewire::test(RecipesManager::class)->call('approveRecipeAction', $recipe->id);
    $product = testProduct('Ogbono Seeds', 'ogbono-seeds');
    $v = \App\Models\ProductVariation::create(['product_id' => $product->id, 'name' => '200g', 'price_cents' => 650, 'stock_quantity' => 9]);
    $ingredient = $recipe->ingredients()->first()->ingredient;
    Livewire::test(RecipesManager::class)->call('openManageOptions', $ingredient->id)
        ->set('selectedVariationId', $v->id)->call('addProductOption');

    $this->get('/')->assertOk()->assertSee('Ogbono Seeds')->assertSee('Add all 1 ingredients');
});

test('adding recipe ingredients refreshes the basket drawer and sends the new count', function () {
    $recipe = unlinkedRecipe();
    Livewire::test(RecipesManager::class)->call('approveRecipeAction', $recipe->id);
    $product = testProduct('Ogbono Seeds', 'ogbono-seeds');
    $v = \App\Models\ProductVariation::create(['product_id' => $product->id, 'name' => '200g', 'price_cents' => 650, 'stock_quantity' => 9]);
    $ingredient = $recipe->ingredients()->first()->ingredient;
    Livewire::test(RecipesManager::class)->call('openManageOptions', $ingredient->id)
        ->set('selectedVariationId', $v->id)->call('addProductOption');

    Livewire::test(\App\Livewire\Store\Kitchen\RecipeDetail::class, ['recipe' => $recipe->fresh()])
        ->call('addAllIngredients')->assertDispatched('cart-updated', count: 1);

    // The drawer re-renders on that event and lists the ingredient.
    Livewire::test(\App\Livewire\Store\CartDrawer::class)->dispatch('cart-updated', count: 1)->assertSee('Ogbono Seeds');
});

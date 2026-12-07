<?php

use App\Livewire\Admin\CountriesManager;
use App\Models\Country;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    $this->staff = User::factory()->create(['is_admin' => true, 'is_active' => true, 'role' => User::ROLE_ASSOCIATE]);
});

it('lists the countries in the admin menu and page', function () {
    Country::create(['name' => 'Ghana', 'slug' => 'ghana', 'sort_order' => 1]);

    $this->actingAs($this->staff)->get('/admin/countries')->assertOk()->assertSee('Ghana')->assertSee('New Country');
    $this->actingAs($this->staff)->get('/admin/reviews')->assertSee(route('admin.countries'), false);
});

it('needs a signed-in staff member', function () {
    $this->get('/admin/countries')->assertRedirect();
});

it('adds a country that then shows on the shop, home tile and country page', function () {
    $page = Livewire::actingAs($this->staff)->test(CountriesManager::class)
        ->call('create')->call('save')->assertHasErrors(['name'])
        ->set('name', 'Senegal')->set('nameFr', 'Sénégal')->set('code', 'sn')->set('demonym', 'Senegalese')
        ->set('tileImage', UploadedFile::fake()->image('tile.png', 200, 200))
        ->call('save')->assertHasNoErrors();

    $country = Country::where('slug', 'senegal')->sole();
    expect($country->code)->toBe('SN')
        ->and($country->is_listed)->toBeTrue()
        ->and($country->image)->toStartWith('storage/countries/senegal-tile-');
    Storage::disk('public')->assertExists(str_replace('storage/', '', $country->image));

    $this->get('/shop')->assertOk()->assertSee('Senegal');
    $this->get('/shop/country/senegal')->assertOk();
    $this->get('/')->assertOk()->assertSee('Senegal');
    $this->get('/kitchen')->assertOk()->assertSee('Senegal');

    // A second country with the same name gets its own address.
    $page->call('create')->set('name', 'Senegal')->call('save');
    expect(Country::pluck('slug')->all())->toContain('senegal-2');
});

it('hides a country from the store and shows it again', function () {
    $country = Country::create(['name' => 'Togo', 'slug' => 'togo', 'sort_order' => 1, 'image' => 'images/store/countries/ghana.webp']);

    Livewire::actingAs($this->staff)->test(CountriesManager::class)->call('toggle', $country->id);

    expect($country->fresh()->is_listed)->toBeFalse();
    $this->get('/shop/country/togo')->assertNotFound();
    $this->get('/shop')->assertDontSee('Togo');
});

it('edits, reorders and removes a picture', function () {
    $a = Country::create(['name' => 'Aaa', 'slug' => 'aaa', 'sort_order' => 1]);
    $b = Country::create(['name' => 'Bbb', 'slug' => 'bbb', 'sort_order' => 2, 'image' => 'storage/countries/x.png']);

    $page = Livewire::actingAs($this->staff)->test(CountriesManager::class)->call('move', $b->id, -1);
    expect(Country::orderBy('sort_order')->pluck('slug')->all())->toBe(['bbb', 'aaa']);

    $page->call('edit', $b->id)->set('name', 'Bbb Renamed')->set('code', 'toolong')->call('save')->assertHasErrors(['code']);
    $page->set('code', 'bb')->call('save')->assertHasNoErrors();
    expect($b->fresh()->name)->toBe('Bbb Renamed')->and($b->fresh()->slug)->toBe('bbb');

    $page->call('edit', $b->id)->call('removeImage', 'image');
    expect($b->fresh()->image)->toBeNull();
});

it('refuses a bad picture and only deletes a country nobody uses', function () {
    $used = Country::create(['name' => 'Used', 'slug' => 'used', 'sort_order' => 1]);
    $empty = Country::create(['name' => 'Empty', 'slug' => 'empty', 'sort_order' => 2]);
    Product::create(['name' => 'Gari', 'slug' => 'gari', 'country_id' => $used->id]);

    $page = Livewire::actingAs($this->staff)->test(CountriesManager::class)
        ->call('edit', $empty->id)->set('tileImage', UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'))
        ->call('save')->assertHasErrors(['tileImage'])->call('resetEditor');

    $page->call('confirmDelete', $used->id)->call('delete');
    expect(Country::where('slug', 'used')->exists())->toBeTrue();

    $page->call('confirmDelete', $empty->id)->call('delete');
    expect(Country::where('slug', 'empty')->exists())->toBeFalse();

    $recipeCountry = Country::create(['name' => 'Rec', 'slug' => 'rec', 'sort_order' => 3]);
    Recipe::create(['name' => 'Stew', 'slug' => 'stew', 'country_id' => $recipeCountry->id]);
    $page->call('confirmDelete', $recipeCountry->id)->call('delete');
    expect(Country::where('slug', 'rec')->exists())->toBeTrue();
});

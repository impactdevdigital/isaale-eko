<?php

use App\Livewire\Admin\ReviewsManager;
use App\Models\Review;
use App\Models\User;
use Livewire\Livewire;

it('shows the reviews staff keep in the admin on the homepage', function () {
    expect(Review::count())->toBe(4);
    Review::where('author', 'Kofi Mensah')->update(['is_active' => false]);

    $this->get('/')->assertOk()->assertSee('Amara Diallo')->assertDontSee('Kofi Mensah');
});

it('lets staff add, edit, reorder, hide and delete reviews', function () {
    $staff = User::factory()->create(['is_admin' => true, 'is_active' => true, 'role' => User::ROLE_ASSOCIATE]);
    $this->actingAs($staff)->get('/admin/reviews')->assertOk()->assertSee('Rwame Okafor');

    $page = Livewire::actingAs($staff)->test(ReviewsManager::class)
        ->call('create')->call('save')->assertHasErrors(['quote', 'author'])
        ->set('quote', 'Best plantain in town.')->set('author', 'Ngozi A.')->call('save')->assertHasNoErrors();

    $new = Review::where('author', 'Ngozi A.')->sole();
    expect($new->sort_order)->toBe(5);

    $page->call('move', $new->id, -1);
    expect(Review::orderBy('sort_order')->pluck('author')->all()[3])->toBe('Ngozi A.');

    $page->call('edit', $new->id)->set('quote', 'Best plantain in Saint John.')->call('save');
    $page->call('toggle', $new->id);
    expect($new->fresh())->quote->toBe('Best plantain in Saint John.')->is_active->toBeFalse();

    $page->call('confirmDelete', $new->id)->call('delete');
    expect(Review::find($new->id))->toBeNull();
});

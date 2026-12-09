<?php

use App\Livewire\Admin\StaffManager;
use App\Models\User;
use Livewire\Livewire;

function staffMember(string $role, array $extra = []): User
{
    return User::factory()->create(['is_admin' => true, 'is_active' => true, 'role' => $role] + $extra);
}

it('shows Staff & Access only to the owner and Support', function () {
    $manager = staffMember(User::ROLE_MANAGER);

    $this->actingAs($manager)->get('/admin/staff')->assertForbidden();
    $this->actingAs($manager)->get('/admin/settings')->assertOk()->assertDontSee(route('admin.staff'));
    $this->actingAs(staffMember(User::ROLE_OWNER))->get('/admin/staff')->assertOk();
    $this->actingAs(staffMember(User::ROLE_SUPPORT))->get('/admin/staff')->assertOk()->assertSee(route('admin.staff'));
});

it('lets the owner remove a manager, but keeps a single owner', function () {
    $owner = staffMember(User::ROLE_OWNER, ['name' => 'Bisi']);
    $manager = staffMember(User::ROLE_MANAGER);

    Livewire::actingAs($owner)->test(StaffManager::class)
        ->call('openDeleteModal', $manager->id)->call('confirmDelete');
    expect(User::find($manager->id))->toBeNull();

    $other = staffMember(User::ROLE_MANAGER);
    Livewire::actingAs($owner)->test(StaffManager::class)
        ->call('openEditModal', $other->id)->set('edit_role', 'owner')->call('updateStaff')
        ->assertHasErrors('edit_role');
    expect($other->fresh()->role)->toBe(User::ROLE_MANAGER);
});

it('never lets anyone give, change or delete the Support account', function () {
    $owner = staffMember(User::ROLE_OWNER);
    $support = staffMember(User::ROLE_SUPPORT, ['email' => 'admin@isaleeeko.com']);

    Livewire::actingAs($owner)->test(StaffManager::class)
        ->call('openDeleteModal', $support->id)->call('confirmDelete')
        ->call('toggleStatus', $support->id)
        ->call('openEditModal', $support->id)->assertSet('showEditModal', false)
        ->call('openCreateModal')->set('create_name', 'X')->set('create_email', 'x@example.com')
        ->set('create_role', 'support')->call('createStaff')->assertHasErrors('create_role');

    expect($support->fresh())->not->toBeNull()->is_active->toBeTrue();

    $support->delete();
    expect(User::find($support->id))->not->toBeNull();
});

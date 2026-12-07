<?php

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('lists accounts for a user allowed to view them', function () {
    $users = User::factory()->count(2)->create();
    $this->actingAs(panelUserWith(['ViewAny:User']));

    $component = Livewire::test(ListUsers::class);

    $component->assertCanSeeTableRecords($users);
});

it('forbids the account list without the ViewAny permission', function () {
    $response = $this->actingAs(panelUserWith(['ViewAny:Question']))->get('/admin/users');

    $response->assertForbidden();
});

it('creates an account with a hashed password and a role', function () {
    $this->actingAs(panelUserWith(['ViewAny:User', 'Create:User']));
    $role = Role::findOrCreate('panel_user');

    $component = Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Rani Lestari',
            'email' => 'rani@example.com',
            'password' => 'sandi-rahasia-9',
            'roles' => [$role->id],
        ])
        ->call('create');

    $component->assertHasNoFormErrors()->assertRedirect();
    $user = User::firstWhere('email', 'rani@example.com');
    expect($user->name)->toBe('Rani Lestari')
        ->and($user->password)->not->toBe('sandi-rahasia-9')
        ->and(Hash::check('sandi-rahasia-9', $user->password))->toBeTrue()
        ->and($user->hasRole('panel_user'))->toBeTrue();
});

it('requires a password of at least eight characters for a new account', function () {
    $this->actingAs(panelUserWith(['ViewAny:User', 'Create:User']));

    $component = Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Rani', 'email' => 'rani@example.com', 'password' => 'pendek'])
        ->call('create');

    $component->assertHasFormErrors(['password']);
    expect(User::where('email', 'rani@example.com')->exists())->toBeFalse();
});

it('rejects an email address that another account already uses', function () {
    $taken = User::factory()->create();
    $this->actingAs(panelUserWith(['ViewAny:User', 'Create:User']));

    $component = Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Rani', 'email' => $taken->email, 'password' => 'sandi-rahasia-9'])
        ->call('create');

    $component->assertHasFormErrors(['email' => 'unique']);
});

it('keeps the current password when the field is left empty', function () {
    $user = User::factory()->create(['password' => 'sandi-lama-123']);
    $this->actingAs(panelUserWith(['ViewAny:User', 'Update:User']));

    $component = Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
        ->fillForm(['name' => 'Nama baru', 'password' => ''])
        ->call('save');

    $component->assertHasNoFormErrors();
    $user->refresh();
    expect($user->name)->toBe('Nama baru')
        ->and(Hash::check('sandi-lama-123', $user->password))->toBeTrue();
});

it('does not let a panel user grant the super admin role', function () {
    $this->actingAs(panelUserWith(['ViewAny:User', 'Create:User']));
    $superAdmin = Role::findOrCreate('super_admin');

    $component = Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Rani',
            'email' => 'rani@example.com',
            'password' => 'sandi-rahasia-9',
            'roles' => [$superAdmin->id],
        ])
        ->call('create');

    $component->assertHasFormErrors(['roles' => 'Hanya super admin yang bisa memberi role super_admin.']);
    expect(User::role('super_admin')->exists())->toBeFalse();
});

it('lets a super admin grant the super admin role', function () {
    $user = User::factory()->create();
    $this->actingAs(panelUserWith(['ViewAny:User', 'Update:User'], 'super_admin'));
    $superAdmin = Role::findOrCreate('super_admin');

    $component = Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
        ->fillForm(['roles' => [$superAdmin->id]])
        ->call('save');

    $component->assertHasNoFormErrors();
    expect($user->fresh()->hasRole('super_admin'))->toBeTrue();
});

it('forbids a panel user from opening a super admin account', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(Role::findOrCreate('super_admin'));

    $response = $this->actingAs(panelUserWith(['ViewAny:User', 'Update:User']))->get("/admin/users/{$superAdmin->getRouteKey()}/edit");

    $response->assertForbidden();
});

it('does not change the roles of the signed-in account', function () {
    $user = panelUserWith(['ViewAny:User', 'Update:User']);
    $editor = Role::findOrCreate('editor');
    $this->actingAs($user);

    $component = Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
        ->fillForm(['roles' => [$editor->id]])
        ->call('save');

    $component->assertHasNoFormErrors();
    expect($user->fresh()->getRoleNames()->all())->toBe(['panel_user']);
});

it('hides the delete action on the signed-in account', function () {
    $user = panelUserWith(['ViewAny:User', 'Update:User', 'Delete:User']);
    $this->actingAs($user);

    $component = Livewire::test(EditUser::class, ['record' => $user->getRouteKey()]);

    $component->assertActionHidden('delete');
});

it('deletes another account', function () {
    $other = User::factory()->create();
    $this->actingAs(panelUserWith(['ViewAny:User', 'Update:User', 'Delete:User']));

    $component = Livewire::test(EditUser::class, ['record' => $other->getRouteKey()])
        ->callAction('delete');

    $component->assertRedirect();
    expect($other->fresh())->toBeNull();
});

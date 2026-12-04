<?php

use App\Models\User;
use Filament\Facades\Filament;
use Spatie\Permission\Models\Role;

it('lets a user with a Shield role into the admin panel', function (string $role) {
    $user = User::factory()->create();
    $user->assignRole(Role::create(['name' => $role]));

    $canAccess = $user->canAccessPanel(Filament::getPanel('admin'));

    expect($canAccess)->toBeTrue();
})->with([
    'super admin' => 'super_admin',
    'panel user' => 'panel_user',
]);

it('keeps a user without any role out of the admin panel', function () {
    $user = User::factory()->create();

    $canAccess = $user->canAccessPanel(Filament::getPanel('admin'));

    expect($canAccess)->toBeFalse();
});

it('keeps a user with an unrelated role out of the admin panel', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::create(['name' => 'editor']));

    $canAccess = $user->canAccessPanel(Filament::getPanel('admin'));

    expect($canAccess)->toBeFalse();
});

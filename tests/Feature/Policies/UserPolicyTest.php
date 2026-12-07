<?php

use App\Models\User;
use App\Policies\UserPolicy;
use Spatie\Permission\Models\Role;

/**
 * An account holding only the given Shield role, created without any permissions.
 */
function accountWithRole(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($role));

    return $user;
}

it('decides who may change or delete an account', function (string $ability, string $actorRole, string $targetRole, bool $expected) {
    $actor = panelUserWith(['Update:User', 'Delete:User'], $actorRole);
    $target = accountWithRole($targetRole);

    $allowed = (new UserPolicy)->{$ability}($actor, $target);

    expect($allowed)->toBe($expected);
})->with([
    'panel user updates a panel user' => ['update', 'panel_user', 'panel_user', true],
    'panel user updates a super admin' => ['update', 'panel_user', 'super_admin', false],
    'super admin updates a super admin' => ['update', 'super_admin', 'super_admin', true],
    'super admin updates a panel user' => ['update', 'super_admin', 'panel_user', true],
    'panel user deletes a panel user' => ['delete', 'panel_user', 'panel_user', true],
    'panel user deletes a super admin' => ['delete', 'panel_user', 'super_admin', false],
    'super admin deletes a super admin' => ['delete', 'super_admin', 'super_admin', true],
]);

it('lets an account change itself but not delete itself', function (string $role) {
    $actor = panelUserWith(['Update:User', 'Delete:User'], $role);

    $policy = new UserPolicy;

    expect($policy->update($actor, $actor))->toBeTrue()
        ->and($policy->delete($actor, $actor))->toBeFalse();
})->with(['panel_user', 'super_admin']);

it('refuses changes without the Shield permission', function () {
    $actor = panelUserWith(['ViewAny:User']);
    $target = accountWithRole('panel_user');

    $policy = new UserPolicy;

    expect($policy->update($actor, $target))->toBeFalse()
        ->and($policy->delete($actor, $target))->toBeFalse();
});

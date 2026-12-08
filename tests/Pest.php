<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(LazilyRefreshDatabase::class)
    // Aset Vite selalu dirender ke http://vite.test, jadi tes tidak butuh build atau dev server.
    ->beforeEach(fn () => Vite::useHotFile(base_path('tests/Fixtures/vite.hot')))
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * A user whose Shield role holds the given permissions (shield:generate grants them to super_admin).
 *
 * @param  list<string>  $permissions
 */
function panelUserWith(array $permissions = [], string $role = 'panel_user'): User
{
    $role = Role::findOrCreate($role);
    foreach ($permissions as $permission) {
        $role->givePermissionTo(Permission::findOrCreate($permission));
    }

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

/**
 * The summary a result page hands to the browser history (resources/js/history.js stores it).
 *
 * @return array<string, string>
 */
function historyEntry(TestResponse $response): array
{
    preg_match('/data-history-entry="([^"]+)"/', $response->getContent(), $matches);
    expect($matches)->toHaveKey(1);

    return json_decode(html_entity_decode($matches[1], ENT_QUOTES), true);
}

/**
 * The session token a take page embeds in its form.
 */
function tokenIn(string $html): string
{
    preg_match('/name="token" value="([^"]+)"/', $html, $matches);
    expect($matches)->toHaveKey(1);

    return $matches[1];
}

/**
 * The tests as written in config/psikotes.php, readable in unit tests that do not boot the app.
 *
 * @return list<array<string, mixed>>
 */
function configuredTests(): array
{
    return (require dirname(__DIR__).'/config/psikotes.php')['tests'];
}

/**
 * Config key of a test, found by slug so inserting a test into the config does not shift it.
 */
function testConfigKey(string $slug): string
{
    $index = array_search($slug, array_column(configuredTests(), 'slug'), true);

    if ($index === false) {
        throw new InvalidArgumentException("config/psikotes.php has no test with slug [{$slug}].");
    }

    return "psikotes.tests.{$index}";
}

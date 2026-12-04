<?php

use App\Models\User;
use Illuminate\Support\Facades\Vite;
use Spatie\Permission\Models\Role;

it('redirects guests from the admin dashboard to the login page', function () {
    $response = $this->get('/admin');

    $response->assertRedirect('/admin/login');
});

it('renders the admin login page with the Kertas theme', function () {
    Vite::useHotFile(base_path('tests/Fixtures/vite.hot'));

    $response = $this->get('/admin/login');

    $response->assertOk();
    $response->assertSee('http://vite.test/resources/css/filament/admin/theme.css', false);
    $response->assertSee("--font-family: 'Plus Jakarta Sans Variable'", false);
    $response->assertSee("--font-family-serif: 'Newsreader Variable'", false);
    $response->assertSee('--primary-600:oklch(0.47 0.08 165)', false);
    $response->assertSee('--gray-950:oklch(0.17 0.007 110)', false);
});

it('forbids a signed-in user without a Shield role from the admin dashboard', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/admin');

    $response->assertForbidden();
});

it('shows the admin dashboard to a super admin', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::create(['name' => 'super_admin']));

    $response = $this->actingAs($user)->get('/admin');

    $response->assertOk();
});

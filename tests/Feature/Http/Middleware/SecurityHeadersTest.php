<?php

use Illuminate\Support\Facades\Vite;

it('sends a strict content security policy whose nonce covers the inline theme script', function () {
    $response = $this->get('/');

    $policy = $response->headers->get('Content-Security-Policy');
    expect($policy)->toContain("default-src 'self'")
        ->toContain("object-src 'none'")
        ->toContain("base-uri 'self'")
        ->toContain("form-action 'self'")
        ->toContain("frame-ancestors 'none'")
        ->not->toContain("script-src 'self' 'unsafe-inline'")
        ->not->toContain('unsafe-eval');
    expect(preg_match("/script-src 'self' 'nonce-([^']+)'/", $policy, $match))->toBe(1);
    $response->assertSee('<script nonce="'.$match[1].'">', false)
        ->assertSee('src="http://vite.test/resources/js/app.js" nonce="'.$match[1].'"', false);
});

it('allows the Vite dev server only while it runs hot', function () {
    $hot = $this->get('/up')->headers->get('Content-Security-Policy');
    Vite::useHotFile(base_path('tests/Fixtures/tidak-ada.hot'));
    $built = $this->get('/up')->headers->get('Content-Security-Policy');

    expect($hot)->toContain('http://vite.test')
        ->and($built)->not->toContain('http://vite.test');
});

it('sends the other security headers on public pages', function () {
    $response = $this->get('/');

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
});

it('sends HSTS only over HTTPS', function () {
    $secure = $this->get('https://localhost/');
    $plain = $this->get('http://localhost/');

    $secure->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    $plain->assertHeaderMissing('Strict-Transport-Security');
});

it('gives the admin panel a policy that still lets Filament run its scripts', function () {
    $response = $this->get('/admin/login');

    $response->assertOk()->assertHeader('X-Frame-Options', 'DENY');
    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("frame-ancestors 'none'")
        ->toContain("object-src 'none'")
        ->not->toContain('script-src');
});

it('leaves local development without security headers', function () {
    $this->app['env'] = 'local';

    $response = $this->get('/');

    $response->assertHeaderMissing('Content-Security-Policy')
        ->assertHeaderMissing('X-Frame-Options');
});

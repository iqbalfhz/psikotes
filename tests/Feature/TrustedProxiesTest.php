<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/_uji/klien', fn (Request $request): array => ['ip' => $request->ip(), 'secure' => $request->secure()]);
});

it('reads the visitor address through Cloudflare and the Coolify proxy', function () {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.9, 173.245.48.10', 'X-Forwarded-Proto' => 'https'])
        ->get('/_uji/klien');

    $response->assertExactJson(['ip' => '203.0.113.9', 'secure' => true]);
});

it('ignores an address the visitor wrote into X-Forwarded-For themselves', function () {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
        ->withHeaders(['X-Forwarded-For' => '1.2.3.4, 203.0.113.9, 2400:cb00::1'])
        ->get('/_uji/klien');

    $response->assertJsonPath('ip', '203.0.113.9');
});

it('ignores forwarded headers from a client that reaches the server directly', function () {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'])
        ->get('/_uji/klien');

    $response->assertExactJson(['ip' => '198.51.100.7', 'secure' => false]);
});

<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/_uji/klien', fn (Request $request): array => [
        'ip' => $request->ip(),
        'secure' => $request->secure(),
        'host' => $request->getHost(),
        'port' => $request->getPort(),
    ]);
});

// cloudflared on the server reaches the container's published port through the Docker gateway.
it('reads the visitor address and HTTPS that Cloudflare passes through the tunnel', function () {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.1'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'])
        ->get('/_uji/klien');

    $response->assertJson(['ip' => '203.0.113.9', 'secure' => true]);
});

it('ignores an address the visitor wrote into X-Forwarded-For themselves', function () {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.1'])
        ->withHeaders(['X-Forwarded-For' => '1.2.3.4, 203.0.113.9'])
        ->get('/_uji/klien');

    $response->assertJsonPath('ip', '203.0.113.9');
});

it('ignores forwarded headers from a client that reaches the port directly', function (string $address) {
    $response = $this->withServerVariables(['REMOTE_ADDR' => $address])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'])
        ->get('/_uji/klien');

    $response->assertJson(['ip' => $address, 'secure' => false]);
})->with([
    'alamat publik' => '198.51.100.7',
    'alamat Cloudflare, misalnya Worker' => '173.245.48.10',
]);

it('ignores a forwarded host and port even from the tunnel', function () {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.1'])
        ->withHeaders(['X-Forwarded-Host' => 'penipu.example', 'X-Forwarded-Port' => '8443'])
        ->get('http://localhost/_uji/klien');

    $response->assertJson(['host' => 'localhost', 'port' => 80]);
});

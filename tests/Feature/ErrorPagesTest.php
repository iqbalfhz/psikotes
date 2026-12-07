<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    config()->set('app.debug', false);
    Route::get('/_uji/galat/{code}', fn (int $code) => $code === 500 ? throw new RuntimeException('rahasia server') : abort($code));
});

it('explains each error in Indonesian with a way back', function (string $uri, int $status, string $title) {
    $response = $this->get($uri);

    $response->assertStatus($status);
    $response->assertSee("<title>{$title} · Latihan Psikotes</title>", false);
    $response->assertSee('href="'.route('home').'"', false);
    $response->assertSee('href="'.route('tests.index').'"', false);
    $response->assertDontSee('rahasia server');
})->with([
    'tidak ditemukan' => ['/halaman-yang-tidak-ada', 404, 'Halaman tidak ditemukan'],
    'sesi habis' => ['/_uji/galat/419', 419, 'Sesi sudah habis'],
    'terlalu sering' => ['/_uji/galat/429', 429, 'Terlalu banyak permintaan'],
    'galat server' => ['/_uji/galat/500', 500, 'Terjadi kesalahan di server'],
    'perawatan' => ['/_uji/galat/503', 503, 'Sedang dalam perawatan'],
]);

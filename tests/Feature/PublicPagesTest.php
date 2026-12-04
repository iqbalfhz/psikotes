<?php

use Illuminate\Support\Facades\Vite;

it('renders each public page with its own title', function (string $uri, string $title) {
    $response = $this->get($uri);

    $response->assertOk();
    $response->assertSee("<title>{$title}</title>", false);
})->with([
    'beranda' => ['/', 'Latihan Psikotes'],
    'daftar tes' => ['/tes', 'Daftar tes · Latihan Psikotes'],
    'tentang' => ['/tentang', 'Tentang · Latihan Psikotes'],
    'penafian' => ['/penafian', 'Penafian · Latihan Psikotes'],
]);

it('marks only the current page in the navigation', function () {
    $response = $this->get('/tentang');

    $response->assertOk();
    expect($response->getContent())
        ->toMatch('#href="[^"]*/tentang"\s+aria-current="page"#')
        ->and(substr_count($response->getContent(), 'aria-current="page"'))->toBe(1);
});

it('lists every planned test on the home page as coming soon', function () {
    $response = $this->get('/');

    $response->assertOk();
    $response->assertSeeInOrder([
        'Deret angka',
        'Penalaran verbal',
        'Penalaran gambar',
        'Hitung cepat',
        'Tes koran (Kraepelin/Pauli)',
        'Tes buta warna',
    ]);
    expect(substr_count($response->getContent(), 'Segera tersedia'))->toBe(6);
});

it('groups the tests page by category with work psychotests first', function () {
    $response = $this->get('/tes');

    $response->assertOk();
    $response->assertSeeInOrder([
        'Psikotes kerja',
        'Deret angka',
        'Tes koran (Kraepelin/Pauli)',
        'Tes buta warna',
        'Baca angka yang tersembunyi di pelat titik berwarna',
    ]);
});

it('restores the saved theme before loading styles and renders the toggle', function () {
    Vite::useHotFile(base_path('tests/Fixtures/vite.hot'));

    $response = $this->get('/');

    $response->assertOk();
    $response->assertSeeInOrder([
        "localStorage.getItem('theme')",
        'http://vite.test/resources/css/app.css',
        'data-theme-toggle',
    ], false);
});

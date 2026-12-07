<?php

it('renders each public page with its own title', function (string $uri, string $title) {
    $response = $this->get($uri);

    $response->assertOk();
    $response->assertSee("<title>{$title}</title>", false);
})->with([
    'beranda' => ['/', 'Latihan Psikotes'],
    'daftar tes' => ['/tes', 'Daftar tes · Latihan Psikotes'],
    'tentang' => ['/tentang', 'Tentang · Latihan Psikotes'],
    'disclaimer' => ['/disclaimer', 'Disclaimer · Latihan Psikotes'],
]);

it('sends the old penafian address to the disclaimer page for good', function () {
    $response = $this->get('/penafian');

    $response->assertRedirect('/disclaimer');
    $response->assertStatus(301);
});

it('marks only the current page in the navigation', function () {
    $response = $this->get('/tentang');

    $response->assertOk();
    expect($response->getContent())
        ->toMatch('#href="[^"]*/tentang"\s+aria-current="page"#')
        ->and(substr_count($response->getContent(), 'aria-current="page"'))->toBe(1);
});

it('lists every planned test on the home page and links only the available ones', function () {
    config()->set('psikotes.tests.1.status', 'segera');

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
    $response->assertSee('href="'.route('tests.show', 'deret-angka').'"', false);
    $response->assertSee('href="'.route('color-vision.show').'"', false);
    $response->assertDontSee('href="'.route('tests.show', 'penalaran-verbal').'"', false);
    expect(substr_count($response->getContent(), 'Segera tersedia'))->toBe(1);
});

it('offers a start link on the tests page only for the available tests', function () {
    config()->set('psikotes.tests.1.status', 'segera');

    $response = $this->get('/tes');

    $response->assertOk();
    $response->assertSee('href="'.route('tests.show', 'deret-angka').'"', false);
    $response->assertSee('href="'.route('color-vision.show').'"', false);
    $response->assertDontSee('href="'.route('tests.show', 'penalaran-verbal').'"', false);
    expect(substr_count($response->getContent(), 'Mulai latihan'))->toBe(5);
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
    $response = $this->get('/');

    $response->assertOk();
    $response->assertSeeInOrder([
        "localStorage.getItem('theme')",
        'http://vite.test/resources/css/app.css',
        'data-theme-toggle',
    ], false);
});

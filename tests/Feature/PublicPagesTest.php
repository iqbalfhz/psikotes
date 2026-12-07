<?php

use App\Providers\AppServiceProvider;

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

it('describes each page for search engines and link previews', function () {
    $response = $this->get('/tentang');

    $response->assertOk();
    $response->assertSee('<link rel="canonical" href="'.url('/tentang').'">', false);
    $response->assertSee('<meta property="og:url" content="'.url('/tentang').'">', false);
    $response->assertSee('<meta property="og:title" content="Tentang · Latihan Psikotes">', false);
    $response->assertSee('<meta property="og:description" content="Tentang Latihan Psikotes: situs latihan psikotes kerja dan tes buta warna, gratis dan tanpa login.">', false);
    $response->assertSee('<meta property="og:locale" content="id_ID">', false);
    $response->assertSee('<link rel="icon" href="'.asset('favicon.svg').'" type="image/svg+xml">', false);
    $response->assertDontSee('noindex');
});

it('builds canonical links from APP_URL in production whatever the Host header says', function () {
    config()->set('app.url', 'https://psikotes.example');
    $this->app['env'] = 'production';
    (new AppServiceProvider($this->app))->boot();

    $response = $this->withHeader('Host', 'penipu.example')->get('http://penipu.example/tentang');

    $response->assertOk();
    $response->assertSee('<link rel="canonical" href="https://psikotes.example/tentang">', false);
    $response->assertDontSee('penipu.example');
});

it('keeps take pages out of search results', function (string $uri) {
    $response = $this->get($uri);

    $response->assertOk();
    $response->assertSee('<meta name="robots" content="noindex">', false);
})->with([
    'pilihan ganda' => '/tes/deret-angka/kerjakan?jumlah=10',
    'penalaran gambar' => '/tes/penalaran-gambar/kerjakan?jumlah=10',
    'tes koran' => '/tes/tes-koran/kerjakan?mode=singkat',
    'buta warna' => '/tes/buta-warna/kerjakan',
]);

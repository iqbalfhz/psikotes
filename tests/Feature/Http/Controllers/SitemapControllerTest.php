<?php

it('lists the public pages and every available test in the sitemap', function () {
    config()->set(testConfigKey('penalaran-verbal').'.status', 'segera');

    $response = $this->get('/sitemap.xml');

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/xml');
    $locations = array_map('strval', simplexml_load_string($response->getContent())->xpath('//*[local-name()="loc"]'));
    expect($locations)->toBe([
        route('home'),
        route('tests.index'),
        route('about'),
        route('disclaimer'),
        route('tests.show', 'deret-angka'),
        route('tests.show', 'penalaran-gambar'),
        route('tests.show', 'hitung-cepat'),
        route('tests.show', 'tes-koran'),
        route('tests.show', 'ketelitian'),
        route('tests.show', 'buta-warna'),
    ]);
});

it('keeps crawlers out of the admin panel and points them to the sitemap', function () {
    $response = $this->get('/robots.txt');

    $response->assertOk();
    $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
    expect($response->getContent())->toBe("User-agent: *\nDisallow: /admin\n\nSitemap: ".url('/sitemap.xml')."\n");
});

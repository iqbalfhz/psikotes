<?php

use App\Support\TestCatalog;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

it('finds an open test on the engine it runs on', function () {
    expect(TestCatalog::available('deret-angka', TestCatalog::FORMAT_MULTIPLE_CHOICE)['name'])->toBe('Deret angka')
        ->and(TestCatalog::find('tes-koran')['format'])->toBe(TestCatalog::FORMAT_KRAEPELIN)
        ->and(TestCatalog::find('tidak-ada'))->toBeNull();
});

it('answers 404 for an unknown test or one that runs on another engine', function (string $slug, string $format) {
    expect(fn () => TestCatalog::available($slug, $format))->toThrow(NotFoundHttpException::class);
})->with([
    'unknown slug' => ['tidak-ada', TestCatalog::FORMAT_MULTIPLE_CHOICE],
    'other engine' => ['deret-angka', TestCatalog::FORMAT_FIGURES],
]);

it('answers 404 while a test is not open yet', function () {
    config()->set('psikotes.tests', TestCatalog::all()
        ->map(fn (array $test): array => $test['slug'] === 'buta-warna' ? ['status' => 'segera'] + $test : $test)
        ->all());

    expect(fn () => TestCatalog::available('buta-warna', TestCatalog::FORMAT_COLOR_PLATES))->toThrow(NotFoundHttpException::class);
});

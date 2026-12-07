<?php

use App\FigureReasoning\FigureRenderer;

it('draws one polygon per copy of the shape', function (int $count) {
    $svg = FigureRenderer::svg(['shape' => 'panah', 'count' => $count, 'rotation' => 0, 'fill' => 'kosong'], 'a');

    expect(substr_count($svg, '<polygon'))->toBe($count);
})->with([1, 2, 3, 4, 5]);

it('changes the drawing when the figure is rotated', function () {
    $upright = FigureRenderer::svg(['shape' => 'el', 'count' => 1, 'rotation' => 0, 'fill' => 'kosong'], 'a');

    $turned = FigureRenderer::svg(['shape' => 'el', 'count' => 1, 'rotation' => 90, 'fill' => 'kosong'], 'a');

    expect($turned)->not->toBe($upright);
});

it('defines a hatch pattern with the given id only for hatched figures', function () {
    $hatched = FigureRenderer::svg(['shape' => 'segitiga', 'count' => 2, 'rotation' => 45, 'fill' => 'arsir'], 'q3-b');

    $solid = FigureRenderer::svg(['shape' => 'segitiga', 'count' => 2, 'rotation' => 45, 'fill' => 'penuh'], 'q3-c');

    expect($hatched)->toContain('<pattern id="arsir-q3-b"')
        ->toContain('fill="url(#arsir-q3-b)"')
        ->and($solid)->not->toContain('<pattern')
        ->toContain('fill="currentColor"');
});

it('never writes text into the SVG', function () {
    $svg = FigureRenderer::svg(['shape' => 'panah', 'count' => 3, 'rotation' => 135, 'fill' => 'arsir'], 'x');

    expect($svg)->toStartWith('<svg')->not->toContain('<text');
});

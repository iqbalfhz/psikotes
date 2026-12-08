<?php

use App\FigureReasoning\FigureRenderer;
use App\FigureReasoning\QuestionGenerator;

it('draws one polygon per copy of the shape', function (int $count) {
    $svg = FigureRenderer::svg(['shape' => 'panah', 'count' => $count, 'rotation' => 0, 'fill' => 'kosong', 'mirror' => false], 'a');

    expect(substr_count($svg, '<polygon'))->toBe($count);
})->with([1, 2, 3, 4, 5]);

it('changes the drawing when the figure is rotated', function () {
    $upright = FigureRenderer::svg(['shape' => 'el', 'count' => 1, 'rotation' => 0, 'fill' => 'kosong', 'mirror' => false], 'a');

    $turned = FigureRenderer::svg(['shape' => 'el', 'count' => 1, 'rotation' => 90, 'fill' => 'kosong', 'mirror' => false], 'a');

    expect($turned)->not->toBe($upright);
});

it('defines a hatch pattern with the given id only for hatched figures', function () {
    $hatched = FigureRenderer::svg(['shape' => 'segitiga', 'count' => 2, 'rotation' => 45, 'fill' => 'arsir', 'mirror' => false], 'q3-b');

    $solid = FigureRenderer::svg(['shape' => 'segitiga', 'count' => 2, 'rotation' => 45, 'fill' => 'penuh', 'mirror' => false], 'q3-c');

    expect($hatched)->toContain('<pattern id="arsir-q3-b"')
        ->toContain('fill="url(#arsir-q3-b)"')
        ->and($solid)->not->toContain('<pattern')
        ->toContain('fill="currentColor"');
});

it('never writes text into the SVG', function () {
    $svg = FigureRenderer::svg(['shape' => 'panah', 'count' => 3, 'rotation' => 135, 'fill' => 'arsir', 'mirror' => false], 'x');

    expect($svg)->toStartWith('<svg')->not->toContain('<text');
});

/**
 * The corners of the first polygon as a sorted set, so drawings can be compared as shapes whatever the point order.
 *
 * @return list<string>
 */
function polygonCorners(string $svg): array
{
    preg_match('/points="([^"]+)"/', $svg, $matches);
    $corners = array_map(function (string $point): string {
        [$x, $y] = array_map(fn (string $value): float => round((float) $value, 1) + 0.0, explode(',', $point));

        return sprintf('%.1f,%.1f', $x, $y);
    }, explode(' ', $matches[1]));
    sort($corners);

    return $corners;
}

it('draws every shape the questions use', function (string $shape) {
    $svg = FigureRenderer::svg(['shape' => $shape, 'count' => 2, 'rotation' => 90, 'fill' => 'arsir', 'mirror' => false], 'a');

    expect(substr_count($svg, '<polygon'))->toBe(2);
})->with(QuestionGenerator::SHAPES);

it('draws a mirrored triangle the same as the original, since the triangle is symmetric', function () {
    $original = FigureRenderer::svg(['shape' => 'segitiga', 'count' => 1, 'rotation' => 0, 'fill' => 'kosong', 'mirror' => false], 'a');

    $mirrored = FigureRenderer::svg(['shape' => 'segitiga', 'count' => 1, 'rotation' => 0, 'fill' => 'kosong', 'mirror' => true], 'a');

    expect(polygonCorners($mirrored))->toBe(polygonCorners($original));
});

it('never draws a mirrored L or flag the same as any turn of the original', function (string $shape) {
    foreach ([0, 90, 180, 270] as $mirroredTurn) {
        $mirrored = polygonCorners(FigureRenderer::svg(['shape' => $shape, 'count' => 1, 'rotation' => $mirroredTurn, 'fill' => 'kosong', 'mirror' => true], 'a'));

        foreach ([0, 90, 180, 270] as $turn) {
            $turned = polygonCorners(FigureRenderer::svg(['shape' => $shape, 'count' => 1, 'rotation' => $turn, 'fill' => 'kosong', 'mirror' => false], 'a'));

            expect($mirrored)->not->toBe($turned, "mirrored at {$mirroredTurn}° equals the original at {$turn}°");
        }
    }
})->with(['el', 'bendera']);

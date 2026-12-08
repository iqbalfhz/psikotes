<?php

use App\ColorVision\Palette;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Simulate full dichromacy with Machado et al. (2009): a model independent of the Viénot one the palette is built on.
 *
 * @param  array{float, float, float}  $linearRgb
 * @return array{float, float, float}
 */
function machadoSimulate(array $linearRgb, string $type): array
{
    $matrix = [
        'protan' => [[0.152286, 1.052583, -0.204868], [0.114503, 0.786281, 0.099216], [-0.003882, -0.048116, 1.051998]],
        'deutan' => [[0.367322, 0.860646, -0.227968], [0.280085, 0.672501, 0.047413], [-0.011820, 0.042940, 0.968881]],
    ][$type];

    return array_map(fn (array $row): float => $row[0] * $linearRgb[0] + $row[1] * $linearRgb[1] + $row[2] * $linearRgb[2], $matrix);
}

/**
 * The OKLab average of a set of shades, as linear RGB.
 *
 * @param  list<string>  $hexes
 * @return array{float, float, float}
 */
function averageShade(array $hexes): array
{
    $labs = array_map(fn (string $hex): array => Palette::toOklab(Palette::hexToLinear($hex)), $hexes);

    return Palette::fromOklab(array_map(fn (int $axis): float => array_sum(array_column($labs, $axis)) / count($labs), [0, 1, 2]));
}

/**
 * @return array{array{float, float, float}, array{float, float, float}}
 */
function plateColours(string $type, int $seed): array
{
    $palette = Palette::forPlate($type, new Randomizer(new Xoshiro256StarStar($seed)));

    return [averageShade($palette['figure']), averageShade($palette['background'])];
}

it('hides the number of a test plate from the deficiency it targets', function (string $type) {
    foreach (range(1, 400) as $seed) {
        [$figure, $background] = plateColours($type, $seed);

        $simulatedDistance = Palette::distance(machadoSimulate($figure, $type), machadoSimulate($background, $type));

        expect($simulatedDistance)->toBeLessThan(0.015, "seed {$seed}");
    }
})->with(['protan', 'deutan']);

it('keeps the number of a test plate clearly visible to normal vision', function (string $type) {
    foreach (range(1, 400) as $seed) {
        [$figure, $background] = plateColours($type, $seed);

        expect(Palette::distance($figure, $background))->toBeGreaterThan(0.09, "seed {$seed}");
    }
})->with(['protan', 'deutan']);

it('keeps the demonstration plate readable for every type of vision', function () {
    [$figure, $background] = plateColours('demo', 1);

    expect(Palette::distance($figure, $background))->toBeGreaterThan(0.25)
        ->and(Palette::distance(machadoSimulate($figure, 'protan'), machadoSimulate($background, 'protan')))->toBeGreaterThan(0.25)
        ->and(Palette::distance(machadoSimulate($figure, 'deutan'), machadoSimulate($background, 'deutan')))->toBeGreaterThan(0.25);
});

it('rejects an unknown plate type', function () {
    expect(fn () => Palette::forPlate('tritan', new Randomizer(new Xoshiro256StarStar(1))))
        ->toThrow(InvalidArgumentException::class);
});

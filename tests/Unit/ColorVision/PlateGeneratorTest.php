<?php

use App\ColorVision\PlateGenerator;

it('draws the same plate for the same seed and a different one for another seed', function () {
    $first = PlateGenerator::render('25', 'protan', 7);

    $again = PlateGenerator::render('25', 'protan', 7);
    $other = PlateGenerator::render('25', 'protan', 8);

    expect($again)->toBe($first)
        ->and($other)->not->toBe($first);
});

it('places every dot inside the plate without overlapping another dot', function () {
    $dots = PlateGenerator::dots('42', 'deutan', 3);

    $outside = [];
    $overlapping = [];
    foreach ($dots as $index => $dot) {
        if (hypot($dot['x'] - 200, $dot['y'] - 200) + $dot['r'] > 186.0) {
            $outside[] = $index;
        }
        foreach (array_slice($dots, $index + 1, preserve_keys: true) as $otherIndex => $other) {
            if (hypot($dot['x'] - $other['x'], $dot['y'] - $other['y']) < $dot['r'] + $other['r']) {
                $overlapping[] = "{$index}-{$otherIndex}";
            }
        }
    }

    expect($outside)->toBe([])
        ->and($overlapping)->toBe([]);
});

it('paints the number and the background from separate sets of shades', function () {
    $dots = collect(PlateGenerator::dots('65', 'deutan', 10));

    $figureColours = $dots->where('figure', true)->pluck('color')->unique();
    $backgroundColours = $dots->where('figure', false)->pluck('color')->unique();

    expect($dots->where('figure', true)->count())->toBeGreaterThan(50)
        ->and($dots->where('figure', false)->count())->toBeGreaterThan(300)
        ->and($figureColours->intersect($backgroundColours))->toBeEmpty();
});

it('draws every digit from 0 to 9', function (string $digit) {
    $figureDots = collect(PlateGenerator::dots($digit, 'demo', 1))->where('figure', true)->count();

    expect($figureDots)->toBeGreaterThan(20);
})->with(['0', '1', '2', '3', '4', '5', '6', '7', '8', '9']);

it('never writes the number as text into the SVG', function () {
    $svg = PlateGenerator::render('96', 'protan', 8);

    expect($svg)->toStartWith('<svg')
        ->not->toContain('<text')
        ->not->toContain('aria-label');
});

it('draws every number in the colour plate list with enough figure dots', function () {
    $numbers = (require dirname(__DIR__, 3).'/config/psikotes.php')['tests'][5]['numbers'];

    expect($numbers)->toHaveCount(30);
    foreach ($numbers as $number) {
        $figureDots = collect(PlateGenerator::dots($number, 'protan', 1))->where('figure', true)->count();

        expect($figureDots)->toBeGreaterThan(strlen($number) * 20, "angka {$number}");
    }
});

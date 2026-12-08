<?php

use App\Support\Chance;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

it('flips both ways and gives both signs', function () {
    $random = new Randomizer(new Xoshiro256StarStar(1));

    $flips = array_map(fn (): bool => Chance::coinFlip($random), range(1, 100));
    $signs = array_map(fn (): int => Chance::sign($random), range(1, 100));

    expect(array_values(array_unique($flips)))->toEqualCanonicalizing([true, false])
        ->and(array_values(array_unique($signs)))->toEqualCanonicalizing([1, -1]);
});

it('comes up about once in the given number of tries', function () {
    $random = new Randomizer(new Xoshiro256StarStar(2));

    $hits = count(array_filter(array_map(fn (): bool => Chance::oneIn($random, 4), range(1, 4000))));

    expect($hits)->toBeGreaterThan(800)->toBeLessThan(1200)
        ->and(Chance::oneIn($random, 1))->toBeTrue();
});

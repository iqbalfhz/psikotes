<?php

use App\Arithmetic\QuestionDeck;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

it('deals every kind before any kind repeats', function () {
    $random = new Randomizer(new Xoshiro256StarStar(3));
    $counter = 0;

    $questions = QuestionDeck::deal($random, ['a', 'b', 'c'], 7, function (string $kind) use (&$counter): array {
        $counter++;

        return ['kind' => $kind, 'body' => "{$kind}{$counter}"];
    });

    $kinds = array_column($questions, 'kind');

    expect($kinds)->toHaveCount(7)
        ->and(array_slice($kinds, 0, 3))->toEqualCanonicalizing(['a', 'b', 'c'])
        ->and(array_slice($kinds, 3, 3))->toEqualCanonicalizing(['a', 'b', 'c']);
});

it('asks again when a body was already dealt', function () {
    $random = new Randomizer(new Xoshiro256StarStar(4));
    $bodies = ['sama', 'sama', 'lain'];

    $questions = QuestionDeck::deal($random, ['a'], 2, function () use (&$bodies): array {
        return ['body' => array_shift($bodies)];
    });

    expect(array_column($questions, 'body'))->toBe(['sama', 'lain']);
});

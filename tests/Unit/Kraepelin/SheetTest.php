<?php

use App\Kraepelin\Sheet;

it('builds the same columns of digits 1 to 9 for the same seed', function () {
    $columns = Sheet::columns(42, 3, 50);

    expect($columns)->toHaveCount(3)
        ->and($columns)->each->toHaveCount(50)
        ->and(array_unique(array_merge(...$columns)))->each->toBeBetween(1, 9)
        ->and(Sheet::columns(42, 3, 50))->toBe($columns)
        ->and(Sheet::columns(43, 3, 50))->not->toBe($columns);
});

it('scores the last digit of each neighbouring sum, column by column', function () {
    // Column one sums to 11, 13, 14; column two to 2, 2, 2.
    $columns = [[3, 8, 5, 9], [1, 1, 1, 1]];

    $score = Sheet::score($columns, ['13', '242']);

    expect($score['columns'])->toBe([
        ['attempted' => 2, 'correct' => 2, 'wrong' => 0],
        ['attempted' => 3, 'correct' => 2, 'wrong' => 1],
    ]);
});

it('summarises speed, accuracy, range and trend', function () {
    $columns = [[3, 8, 5, 9], [1, 1, 1, 1]];

    $score = Sheet::score($columns, ['13', '242']);

    expect($score['speed'])->toBe(2.5)
        ->and($score['errors'])->toBe(1)
        ->and($score['accuracy'])->toBe(80.0)
        ->and($score['range'])->toBe(1)
        ->and($score['trend'])->toBe(1.0);
});

it('shows a falling trend when the second half slows down', function () {
    $columns = array_fill(0, 4, [1, 1, 1, 1, 1]);

    $score = Sheet::score($columns, ['2222', '2222', '22', '']);

    expect($score['trend'])->toBe(-3.0)
        ->and($score['range'])->toBe(4);
});

it('ignores digits typed beyond the last pair and counts a blank column as nothing done', function () {
    $columns = [[1, 2, 3], [4, 5, 6]];

    $score = Sheet::score($columns, ['35999']);

    expect($score['columns'])->toBe([
        ['attempted' => 2, 'correct' => 2, 'wrong' => 0],
        ['attempted' => 0, 'correct' => 0, 'wrong' => 0],
    ])->and($score['accuracy'])->toBe(100.0);
});

it('reports zero accuracy instead of dividing by zero when nothing was answered', function () {
    $score = Sheet::score([[1, 2, 3]], []);

    expect($score['speed'])->toBe(0.0)
        ->and($score['accuracy'])->toBe(0.0)
        ->and($score['errors'])->toBe(0);
});

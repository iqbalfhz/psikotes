<?php

use App\NumberSeries\QuestionGenerator;

/**
 * The shown terms of a question body such as "3, 7, 11, 15, 19, …".
 *
 * @return list<int>
 */
function seriesTerms(string $body): array
{
    return array_map('intval', explode(', ', str_replace(', …', '', $body)));
}

/**
 * @param  list<int|float>  $values
 * @return list<int|float>
 */
function seriesDifferences(array $values): array
{
    return array_map(fn (int $index): int|float => $values[$index + 1] - $values[$index], range(0, count($values) - 2));
}

/**
 * What every common series rule that fits all shown terms predicts next, worked out without the generator.
 * A fair question has at least one prediction, and all of them equal the key.
 *
 * @param  list<int>  $terms
 * @return list<int|float>
 */
function seriesPredictions(array $terms): array
{
    $count = count($terms);
    $last = $terms[$count - 1];
    $predictions = [];

    // Constant differences of order 1 to 3, each order with at least two values to compare.
    $levels = [];
    $level = $terms;
    for ($order = 1; $order <= 3; $order++) {
        $level = seriesDifferences($level);
        $levels[] = $level;
        if (count($level) >= 2 && count(array_unique($level)) === 1) {
            $next = $level[0];
            foreach (array_reverse(array_slice($levels, 0, -1)) as $upper) {
                $next += end($upper);
            }
            $predictions[] = $last + $next;
            break;
        }
    }

    // Constant ratio, including a fraction such as one third.
    if (! in_array(0, $terms, true) && $terms[1] !== $terms[0]) {
        $isGeometric = true;
        for ($index = 1; $index < $count - 1; $index++) {
            $isGeometric = $isGeometric && $terms[$index + 1] * $terms[$index - 1] === $terms[$index] ** 2;
        }
        if ($isGeometric) {
            $predictions[] = $last * $last / $terms[$count - 2];
        }
    }

    // Two differences taking turns, each seen at least twice.
    $differences = seriesDifferences($terms);
    if (count($differences) >= 4 && $differences[0] !== $differences[1]) {
        $isAlternating = true;
        foreach ($differences as $index => $difference) {
            $isAlternating = $isAlternating && $difference === $differences[$index % 2];
        }
        if ($isAlternating) {
            $predictions[] = $last + $differences[count($differences) % 2];
        }
    }

    // Two arithmetic series woven together, each with at least three shown terms.
    if ($count >= 6) {
        $even = array_values(array_filter($terms, fn (int $index): bool => $index % 2 === 0, ARRAY_FILTER_USE_KEY));
        $odd = array_values(array_filter($terms, fn (int $index): bool => $index % 2 === 1, ARRAY_FILTER_USE_KEY));
        if (count(array_unique(seriesDifferences($even))) === 1 && count(array_unique(seriesDifferences($odd))) === 1) {
            $series = $count % 2 === 0 ? $even : $odd;
            $predictions[] = end($series) + seriesDifferences($series)[0];
        }
    }

    // Each term is the sum of the two before it.
    $isSumOfTwo = true;
    for ($index = 2; $index < $count; $index++) {
        $isSumOfTwo = $isSumOfTwo && $terms[$index] === $terms[$index - 1] + $terms[$index - 2];
    }
    if ($isSumOfTwo) {
        $predictions[] = $last + $terms[$count - 2];
    }

    // The same multiply-and-add every step: next = a × term + b.
    if ($terms[1] !== $terms[0]) {
        $factor = ($terms[2] - $terms[1]) / ($terms[1] - $terms[0]);
        $offset = $terms[1] - $factor * $terms[0];
        $isLinear = true;
        for ($index = 1; $index < $count; $index++) {
            $isLinear = $isLinear && abs($terms[$index] - ($factor * $terms[$index - 1] + $offset)) < 1e-9;
        }
        if ($isLinear) {
            $predictions[] = $factor * $last + $offset;
        }
    }

    // Multiply and add taking turns, starting with either.
    foreach ([true, false] as $multipliesFirst) {
        $factor = $multipliesFirst ? $terms[1] / $terms[0] : $terms[2] / $terms[1];
        $offset = $multipliesFirst ? $terms[2] - $terms[1] : $terms[1] - $terms[0];
        $fits = $factor != 1 && $count >= 5;
        for ($index = 1; $index < $count; $index++) {
            $multiplies = (($index - 1) % 2 === 0) === $multipliesFirst;
            $expected = $multiplies ? $factor * $terms[$index - 1] : $terms[$index - 1] + $offset;
            $fits = $fits && abs($terms[$index] - $expected) < 1e-9;
        }
        if ($fits) {
            $predictions[] = (($count - 1) % 2 === 0) === $multipliesFirst ? $factor * $last : $last + $offset;
        }
    }

    // Consecutive prime numbers.
    $isPrime = function (int $value): bool {
        for ($divisor = 2; $divisor * $divisor <= $value; $divisor++) {
            if ($value % $divisor === 0) {
                return false;
            }
        }

        return $value >= 2;
    };
    $nextPrime = function (int $value) use ($isPrime): int {
        do {
            $value++;
        } while (! $isPrime($value));

        return $value;
    };
    $areConsecutivePrimes = $isPrime($terms[0]);
    for ($index = 1; $index < $count; $index++) {
        $areConsecutivePrimes = $areConsecutivePrimes && $terms[$index] === $nextPrime($terms[$index - 1]);
    }
    if ($areConsecutivePrimes) {
        $predictions[] = $nextPrime($last);
    }

    // Ratios between neighbours, where every term divides the next one.
    $ratios = [];
    for ($index = 1; $index < $count; $index++) {
        $ratios[] = $terms[$index] % $terms[$index - 1] === 0 ? intdiv($terms[$index], $terms[$index - 1]) : null;
    }
    if (! in_array(null, $ratios, true)) {
        // The multiplier grows by one each step: ×1, ×2, ×3, …
        if (count($ratios) >= 3 && seriesDifferences($ratios) === array_fill(0, count($ratios) - 1, 1)) {
            $predictions[] = $last * (end($ratios) + 1);
        }

        // Two multipliers taking turns, each seen at least twice.
        if (count($ratios) >= 4 && $ratios[0] !== $ratios[1]) {
            $isAlternating = true;
            foreach ($ratios as $index => $ratio) {
                $isAlternating = $isAlternating && $ratio === $ratios[$index % 2];
            }
            if ($isAlternating) {
                $predictions[] = $last * $ratios[count($ratios) % 2];
            }
        }
    }

    // Each term is the sum of the three before it.
    if ($count >= 6) {
        $isSumOfThree = true;
        for ($index = 3; $index < $count; $index++) {
            $isSumOfThree = $isSumOfThree && $terms[$index] === $terms[$index - 1] + $terms[$index - 2] + $terms[$index - 3];
        }
        if ($isSumOfThree) {
            $predictions[] = $last + $terms[$count - 2] + $terms[$count - 3];
        }
    }

    // Two series woven together where at least one multiplies, each with at least four shown terms.
    if ($count >= 8) {
        $even = array_values(array_filter($terms, fn (int $index): bool => $index % 2 === 0, ARRAY_FILTER_USE_KEY));
        $odd = array_values(array_filter($terms, fn (int $index): bool => $index % 2 === 1, ARRAY_FILTER_USE_KEY));
        $nextOf = function (array $series): ?array {
            $differences = seriesDifferences($series);
            if (count(array_unique($differences)) === 1 && $differences[0] !== 0) {
                return ['tambah', end($series) + $differences[0]];
            }
            $isGeometric = $series[1] !== $series[0];
            for ($index = 1; $index < count($series) - 1; $index++) {
                $isGeometric = $isGeometric && $series[$index + 1] * $series[$index - 1] === $series[$index] ** 2;
            }

            return $isGeometric ? ['kali', end($series) * end($series) / $series[count($series) - 2]] : null;
        };
        [$evenNext, $oddNext] = [$nextOf($even), $nextOf($odd)];
        if ($evenNext !== null && $oddNext !== null && in_array('kali', [$evenNext[0], $oddNext[0]], true)) {
            $predictions[] = $count % 2 === 0 ? $evenNext[1] : $oddNext[1];
        }
    }

    return $predictions;
}

it('predicts the new series rules the way a person would', function (array $terms, int|float $next) {
    expect(seriesPredictions($terms))->toContain($next);
})->with([
    'bilangan prima' => [[11, 13, 17, 19, 23], 29],
    'pengali naik' => [[2, 2, 4, 12, 48], 240],
    'pengali bergantian' => [[1, 2, 6, 12, 36], 72],
    'jumlah tiga suku' => [[1, 2, 3, 6, 11, 20], 37],
    'deret tambah dan deret kali berselang' => [[2, 3, 4, 7, 8, 11, 16, 15], 32],
]);

it('includes the series patterns common in work psychotests', function () {
    expect(QuestionGenerator::PATTERNS)->toContain('prima', 'kali-naik', 'kali-bergantian', 'jumlah-tiga', 'berselang-kali');
});

it('builds the same questions for the same seed', function () {
    expect(QuestionGenerator::questions(42, 30))->toBe(QuestionGenerator::questions(42, 30))
        ->and(QuestionGenerator::questions(42, 30))->not->toBe(QuestionGenerator::questions(43, 30));
});

it('deals every pattern once before repeating one', function () {
    foreach (range(1, 50) as $seed) {
        $patterns = array_column(QuestionGenerator::questions($seed, count(QuestionGenerator::PATTERNS)), 'pattern');

        expect($patterns)->toEqualCanonicalizing(QuestionGenerator::PATTERNS);
    }
});

it('never repeats a question within a session', function () {
    foreach (range(1, 50) as $seed) {
        expect(array_unique(array_column(QuestionGenerator::questions($seed, 30), 'body')))->toHaveCount(30);
    }
});

it('gives every question five ascending options and a key that every fitting rule agrees on', function () {
    foreach (range(1, 300) as $seed) {
        foreach (QuestionGenerator::questions($seed, 30) as $question) {
            $terms = seriesTerms($question['body']);
            $values = array_values(array_map('intval', $question['options']));
            $key = (int) $question['options'][$question['answer']];
            $predictions = seriesPredictions($terms);
            $context = "seed {$seed}: {$question['body']}";

            expect(array_keys($question['options']))->toBe(['A', 'B', 'C', 'D', 'E'], $context)
                ->and(array_map('strval', $values))->toBe(array_values($question['options']), $context)
                ->and($values)->toBe(array_values(array_unique($values)), $context)
                ->and($values === array_values(collect($values)->sort()->all()))->toBeTrue($context)
                ->and(min([...$terms, ...$values]))->toBeGreaterThanOrEqual(1, $context)
                ->and(max([...$terms, ...$values]))->toBeLessThanOrEqual(999, $context)
                ->and($predictions)->not->toBeEmpty($context);

            foreach ($predictions as $prediction) {
                expect(abs($prediction - $key))->toBeLessThan(1e-9, $context);
            }
        }
    }
});

it('spreads the key over all five positions', function () {
    $keys = collect(range(1, 100))
        ->flatMap(fn (int $seed): array => array_column(QuestionGenerator::questions($seed, 30), 'answer'))
        ->countBy();

    expect($keys->keys()->sort()->values()->all())->toBe(['A', 'B', 'C', 'D', 'E']);
    foreach ($keys as $key => $total) {
        expect($total / 3000)->toBeGreaterThan(0.1, $key);
    }
});

it('ends each explanation with the calculation that gives the key', function () {
    foreach (range(1, 100) as $seed) {
        foreach (QuestionGenerator::questions($seed, 30) as $question) {
            expect($question['explanation'])->toEndWith(' = '.$question['options'][$question['answer']].'.');
        }
    }
});

<?php

use App\Arithmetic\QuestionGenerator;

/**
 * A number written the Indonesian way: thousands dot, decimal comma.
 */
function indonesianNumber(string $text): float
{
    return (float) str_replace(['.', ','], ['', '.'], $text);
}

/**
 * Evaluate a question body such as "(36 + 24) : 5 = …" without the generator and without eval().
 * Grammar: sum of products of factors; a factor may carry ², ³ or %, a primary may start with √, and "dari" means ×.
 */
function evaluateArithmetic(string $body): float
{
    preg_match_all('/\d{1,3}(?:\.\d{3})+(?:,\d+)?|\d+(?:,\d+)?|dari|[+−×:\/()%²³√]/u', str_replace(' = …', '', $body), $matches);
    $tokens = $matches[0];
    $position = 0;

    $primary = null;
    $factor = function () use (&$tokens, &$position, &$primary): float {
        $value = $primary();
        while (in_array($tokens[$position] ?? null, ['²', '³', '%'], true)) {
            $value = match ($tokens[$position++]) {
                '²' => $value ** 2,
                '³' => $value ** 3,
                '%' => $value / 100,
            };
        }

        return $value;
    };
    $term = function () use (&$tokens, &$position, $factor): float {
        $value = $factor();
        while (in_array($tokens[$position] ?? null, ['×', 'dari', ':', '/'], true)) {
            $operator = $tokens[$position++];
            $right = $factor();
            $value = in_array($operator, ['×', 'dari'], true) ? $value * $right : $value / $right;
        }

        return $value;
    };
    $expression = function () use (&$tokens, &$position, $term): float {
        $value = $term();
        while (in_array($tokens[$position] ?? null, ['+', '−'], true)) {
            $operator = $tokens[$position++];
            $value = $operator === '+' ? $value + $term() : $value - $term();
        }

        return $value;
    };
    $primary = function () use (&$tokens, &$position, &$primary, $expression): float {
        $token = $tokens[$position++];
        if ($token === '√') {
            return sqrt($primary());
        }
        if ($token === '(') {
            $value = $expression();
            $position++;

            return $value;
        }

        return indonesianNumber($token);
    };

    $value = $expression();
    expect($position)->toBe(count($tokens), "unread tokens in {$body}");

    return $value;
}

it('evaluates Indonesian notation the way the questions are written', function (string $body, float $expected) {
    expect(evaluateArithmetic($body))->toEqualWithDelta($expected, 1e-9);
})->with([
    ['1.000 − 357 = …', 643],
    ['(36 + 24) : 5 = …', 12],
    ['25% dari 240 = …', 60],
    ['3/4 × 64 = …', 48],
    ['1/3 dari 147 = …', 49],
    ['2,5 × 18 = …', 45],
    ['9² − 4² = …', 65],
    ['72 : 0,5 = …', 144],
    ['48 − 6 × 5 = …', 18],
    ['√144 + 15 = …', 27],
    ['√81 × 4 = …', 36],
    ['4³ − 3² = …', 55],
    ['(14 + 6) × (9 − 4) = …', 100],
]);

it('includes the kinds common in work psychotests', function () {
    expect(QuestionGenerator::KINDS)->toContain('campuran', 'akar', 'pangkat-tiga', 'kurung-ganda');
});

it('builds the same questions for the same seed', function () {
    expect(QuestionGenerator::questions(42, 30))->toBe(QuestionGenerator::questions(42, 30))
        ->and(QuestionGenerator::questions(42, 30))->not->toBe(QuestionGenerator::questions(43, 30));
});

it('deals every kind once before repeating one', function () {
    foreach (range(1, 50) as $seed) {
        expect(array_column(QuestionGenerator::questions($seed, count(QuestionGenerator::KINDS)), 'kind'))->toEqualCanonicalizing(QuestionGenerator::KINDS);
    }
});

it('never repeats a question within a session', function () {
    foreach (range(1, 50) as $seed) {
        expect(array_unique(array_column(QuestionGenerator::questions($seed, 30), 'body')))->toHaveCount(30);
    }
});

it('marks as key the only option that equals the calculation', function () {
    foreach (range(1, 300) as $seed) {
        foreach (QuestionGenerator::questions($seed, 30) as $question) {
            $result = evaluateArithmetic($question['body']);
            $values = array_values(array_map(indonesianNumber(...), $question['options']));
            $context = "seed {$seed}: {$question['body']}";

            expect(array_keys($question['options']))->toBe(['A', 'B', 'C', 'D', 'E'], $context)
                ->and(fmod($result, 1.0))->toEqualWithDelta(0.0, 1e-9, $context)
                ->and(indonesianNumber($question['options'][$question['answer']]))->toEqualWithDelta($result, 1e-9, $context)
                ->and($values)->toBe(array_values(array_unique($values)), $context)
                ->and($values === array_values(collect($values)->sort()->all()))->toBeTrue($context)
                ->and(min($values))->toBeGreaterThanOrEqual(1.0, $context);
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

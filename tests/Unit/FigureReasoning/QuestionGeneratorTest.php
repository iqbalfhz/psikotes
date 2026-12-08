<?php

use App\FigureReasoning\QuestionGenerator;

/**
 * Normalise a figure so two figures can be compared regardless of key order.
 *
 * @param  array{shape: string, count: int, rotation: int, fill: string, mirror: bool}  $figure
 */
function figureKey(array $figure): string
{
    return "{$figure['shape']}|{$figure['count']}|".((($figure['rotation'] % 360) + 360) % 360)."|{$figure['fill']}|".($figure['mirror'] ? 'cermin' : 'asli');
}

/**
 * The key of the only option that differs from the other four in shape, count, fill or mirroring, ignoring turns;
 * null when no option or more than one option stands out that way.
 *
 * @param  array<string, array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>  $options
 */
function oddOneOut(array $options): ?string
{
    $standsOut = [];
    foreach ($options as $key => $option) {
        $others = array_diff_key($options, [$key => true]);
        foreach (['shape', 'count', 'fill', 'mirror'] as $attribute) {
            $values = array_values(array_unique(array_map(fn (array $figure): string => var_export($figure[$attribute], true), $others)));
            if (count($values) === 1 && var_export($option[$attribute], true) !== $values[0]) {
                $standsOut[$key] = true;
            }
        }
    }

    return count($standsOut) === 1 ? array_key_first($standsOut) : null;
}

/**
 * Work out the next figure of a series from the four shown figures alone, or null when they follow no fixed step.
 *
 * @param  list<array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>  $terms
 * @return array{shape: string, count: int, rotation: int, fill: string, mirror: bool}|null
 */
function nextInSeries(array $terms): ?array
{
    $fills = ['kosong', 'arsir', 'penuh'];
    $steps = [];
    for ($index = 1; $index < count($terms); $index++) {
        if ($terms[$index]['shape'] !== $terms[0]['shape'] || $terms[$index]['mirror'] !== $terms[0]['mirror']) {
            return null;
        }
        $steps[] = [
            (($terms[$index]['rotation'] - $terms[$index - 1]['rotation']) % 360 + 360) % 360,
            $terms[$index]['count'] - $terms[$index - 1]['count'],
            (array_search($terms[$index]['fill'], $fills, true) - array_search($terms[$index - 1]['fill'], $fills, true) + 3) % 3,
        ];
    }
    if (count(array_unique(array_map('json_encode', $steps))) !== 1 || $steps[0] === [0, 0, 0]) {
        return null;
    }

    $last = end($terms);

    return [
        'shape' => $last['shape'],
        'count' => $last['count'] + $steps[0][1],
        'rotation' => ($last['rotation'] + $steps[0][0]) % 360,
        'fill' => $fills[(array_search($last['fill'], $fills, true) + $steps[0][2]) % 3],
        'mirror' => $last['mirror'],
    ];
}

/**
 * Apply the change from the first to the second figure onto the third one.
 *
 * @param  list<array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>  $prompt
 * @return array{shape: string, count: int, rotation: int, fill: string, mirror: bool}|null
 */
function completeAnalogy(array $prompt): ?array
{
    [$first, $second, $third] = $prompt;
    if (figureKey($first) === figureKey($second) || $first['mirror'] !== $second['mirror']) {
        return null;
    }
    // A fill change only transfers when the third figure starts from the same fill as the first.
    if ($first['fill'] !== $second['fill'] && $third['fill'] !== $first['fill']) {
        return null;
    }

    return [
        'shape' => $third['shape'],
        'count' => $third['count'] + $second['count'] - $first['count'],
        'rotation' => (($third['rotation'] + $second['rotation'] - $first['rotation']) % 360 + 360) % 360,
        'fill' => $first['fill'] !== $second['fill'] ? $second['fill'] : $third['fill'],
        'mirror' => $third['mirror'],
    ];
}

it('builds the same questions for the same seed', function () {
    $questions = QuestionGenerator::questions(7, 10);

    expect(QuestionGenerator::questions(7, 10))->toBe($questions)
        ->and(QuestionGenerator::questions(8, 10))->not->toBe($questions);
});

it('cycles through series, analogy and odd-one-out questions', function () {
    $types = array_column(QuestionGenerator::questions(1, 6), 'type');

    expect($types)->toBe(['deret', 'analogi', 'beda', 'deret', 'analogi', 'beda']);
});

it('includes the flag and the half circle among the shapes', function () {
    expect(QuestionGenerator::SHAPES)->toContain('bendera', 'setengah-lingkaran');
});

it('gives every question five distinct valid options with exactly one that follows the rule', function () {
    $problems = [];

    foreach (range(1, 300) as $seed) {
        foreach (QuestionGenerator::questions($seed, 12) as $number => $question) {
            $label = "seed {$seed} question {$number} ({$question['type']})";
            $oddKey = $question['type'] === 'beda' ? oddOneOut($question['options']) : null;
            $expected = match ($question['type']) {
                'deret' => nextInSeries($question['prompt']),
                'analogi' => completeAnalogy($question['prompt']),
                'beda' => $oddKey === null ? null : $question['options'][$oddKey],
            };
            $optionKeys = array_map('figureKey', $question['options']);

            if ($expected === null) {
                $problems[] = "{$label}: the shown figures follow no single rule";

                continue;
            }
            if (array_keys($question['options']) !== ['A', 'B', 'C', 'D', 'E'] || count(array_unique($optionKeys)) !== 5) {
                $problems[] = "{$label}: options are not five distinct figures keyed A-E";
            }
            if (($optionKeys[$question['answer']] ?? null) !== figureKey($expected)) {
                $problems[] = "{$label}: key {$question['answer']} is not the figure the rule gives";
            }
            if (count(array_keys($optionKeys, figureKey($expected), true)) !== 1) {
                $problems[] = "{$label}: the rule matches more than one option";
            }
            foreach ($question['options'] as $option) {
                if ($option['count'] < 1 || $option['count'] > 5 || ! in_array($option['shape'], QuestionGenerator::SHAPES, true)) {
                    $problems[] = "{$label}: option outside the drawable range";
                }
            }
        }
    }

    expect($problems)->toBe([]);
});

it('asks odd-one-out questions without a prompt row', function () {
    foreach (QuestionGenerator::questions(5, 12) as $question) {
        expect($question['prompt'] === [])->toBe($question['type'] === 'beda');
    }
});

it('mirrors only the L and the flag, and only in some odd-one-out questions', function () {
    $wronglyMirrored = [];
    $mirrorQuestions = 0;

    foreach (range(1, 300) as $seed) {
        foreach (QuestionGenerator::questions($seed, 12) as $number => $question) {
            $figures = [...$question['prompt'], ...array_values($question['options'])];
            foreach ($figures as $figure) {
                if ($figure['mirror'] && ($question['type'] !== 'beda' || ! in_array($figure['shape'], ['el', 'bendera'], true))) {
                    $wronglyMirrored[] = "seed {$seed} question {$number}";
                }
            }
            $mirrorQuestions += in_array(true, array_column($figures, 'mirror'), true) ? 1 : 0;
        }
    }

    expect($wronglyMirrored)->toBe([])
        ->and($mirrorQuestions)->toBeGreaterThan(300)->toBeLessThan(900);
});

it('shows a turn in an analogy only on the L or the flag, which cannot be mistaken for a mirror image', function () {
    $turnedOnSymmetricShape = [];

    foreach (range(1, 300) as $seed) {
        foreach (QuestionGenerator::questions($seed, 12) as $number => $question) {
            if ($question['type'] !== 'analogi') {
                continue;
            }
            [$first, $second] = $question['prompt'];
            if ($first['rotation'] !== $second['rotation'] && ! in_array($first['shape'], ['el', 'bendera'], true)) {
                $turnedOnSymmetricShape[] = "seed {$seed} question {$number}";
            }
        }
    }

    expect($turnedOnSymmetricShape)->toBe([]);
});

it('explains each question in Indonesian without leaving the rule out', function () {
    $questions = QuestionGenerator::questions(3, 12);

    foreach ($questions as $question) {
        expect($question['explanation'])->toEndWith('.')
            ->and($question['explanation'])->toMatch('/berputar|diputar|bertambah satu|isiannya|hanya satu/');
    }
});

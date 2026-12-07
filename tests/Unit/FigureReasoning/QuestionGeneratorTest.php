<?php

use App\FigureReasoning\QuestionGenerator;

/**
 * Normalise a figure so two figures can be compared regardless of key order.
 *
 * @param  array{shape: string, count: int, rotation: int, fill: string}  $figure
 */
function figureKey(array $figure): string
{
    return "{$figure['shape']}|{$figure['count']}|".((($figure['rotation'] % 360) + 360) % 360)."|{$figure['fill']}";
}

/**
 * Work out the next figure of a series from the four shown figures alone, or null when they follow no fixed step.
 *
 * @param  list<array{shape: string, count: int, rotation: int, fill: string}>  $terms
 * @return array{shape: string, count: int, rotation: int, fill: string}|null
 */
function nextInSeries(array $terms): ?array
{
    $fills = ['kosong', 'arsir', 'penuh'];
    $steps = [];
    for ($index = 1; $index < count($terms); $index++) {
        if ($terms[$index]['shape'] !== $terms[0]['shape']) {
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
    ];
}

/**
 * Apply the change from the first to the second figure onto the third one.
 *
 * @param  list<array{shape: string, count: int, rotation: int, fill: string}>  $prompt
 * @return array{shape: string, count: int, rotation: int, fill: string}|null
 */
function completeAnalogy(array $prompt): ?array
{
    [$first, $second, $third] = $prompt;
    if (figureKey($first) === figureKey($second)) {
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
    ];
}

it('builds the same questions for the same seed', function () {
    $questions = QuestionGenerator::questions(7, 10);

    expect(QuestionGenerator::questions(7, 10))->toBe($questions)
        ->and(QuestionGenerator::questions(8, 10))->not->toBe($questions);
});

it('alternates series and analogy questions', function () {
    $types = array_column(QuestionGenerator::questions(1, 6), 'type');

    expect($types)->toBe(['deret', 'analogi', 'deret', 'analogi', 'deret', 'analogi']);
});

it('gives every question five distinct valid options with exactly one that follows the rule', function () {
    $problems = [];

    foreach (range(1, 300) as $seed) {
        foreach (QuestionGenerator::questions($seed, 10) as $number => $question) {
            $label = "seed {$seed} question {$number} ({$question['type']})";
            $expected = $question['type'] === 'deret' ? nextInSeries($question['prompt']) : completeAnalogy($question['prompt']);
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

it('shows a turn in an analogy only on the L shape, which cannot be mistaken for a mirror image', function () {
    $turnedOnSymmetricShape = [];

    foreach (range(1, 300) as $seed) {
        foreach (QuestionGenerator::questions($seed, 10) as $number => $question) {
            [$first, $second] = $question['prompt'];
            if ($question['type'] === 'analogi' && $first['rotation'] !== $second['rotation'] && $first['shape'] !== 'el') {
                $turnedOnSymmetricShape[] = "seed {$seed} question {$number}";
            }
        }
    }

    expect($turnedOnSymmetricShape)->toBe([]);
});

it('explains each question in Indonesian without leaving the rule out', function () {
    $questions = QuestionGenerator::questions(3, 10);

    foreach ($questions as $question) {
        expect($question['explanation'])->toEndWith('.')
            ->and($question['explanation'])->toMatch('/berputar|diputar|bertambah satu|isiannya/');
    }
});

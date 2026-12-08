<?php

use App\DataComparison\QuestionGenerator;

/**
 * Edit distance where swapping two neighbouring characters counts as one edit (optimal string alignment), written apart from the generator.
 */
function comparisonEditDistance(string $first, string $second): int
{
    $a = mb_str_split($first);
    $b = mb_str_split($second);
    $distance = [];

    for ($i = 0; $i <= count($a); $i++) {
        for ($j = 0; $j <= count($b); $j++) {
            if ($i === 0 || $j === 0) {
                $distance[$i][$j] = max($i, $j);

                continue;
            }

            $cost = $a[$i - 1] === $b[$j - 1] ? 0 : 1;
            $distance[$i][$j] = min($distance[$i - 1][$j] + 1, $distance[$i][$j - 1] + 1, $distance[$i - 1][$j - 1] + $cost);

            if ($i > 1 && $j > 1 && $a[$i - 1] === $b[$j - 2] && $a[$i - 2] === $b[$j - 1]) {
                $distance[$i][$j] = min($distance[$i][$j], $distance[$i - 2][$j - 2] + 1);
            }
        }
    }

    return $distance[count($a)][count($b)];
}

function comparisonCharacterClass(string $character): string
{
    return match (true) {
        ctype_digit($character) => 'digit',
        mb_strtolower($character) === $character => 'kecil',
        default => 'besar',
    };
}

/**
 * The runs of letters and digits, i.e. the text without spaces and punctuation.
 *
 * @return list<string>
 */
function comparisonRuns(string $text): array
{
    return preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
}

/**
 * @return list<array{kind: string, body: string, options: array<string, string>, answer: string, explanation: string}>
 */
function comparisonQuestions(int $seeds = 300): array
{
    return collect(range(1, $seeds))
        ->flatMap(fn (int $seed): array => array_map(fn (array $question): array => $question + ['seed' => $seed], QuestionGenerator::questions($seed, 2 * count(QuestionGenerator::KINDS))))
        ->all();
}

it('includes the kinds of data common in clerical accuracy tests', function () {
    expect(QuestionGenerator::KINDS)->toBe(['nama', 'alamat', 'telepon', 'rekening', 'kode', 'nominal', 'tanggal']);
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

it('marks as key the only option identical to the data and keeps every other option one edit away', function () {
    foreach (comparisonQuestions() as $question) {
        $context = "seed {$question['seed']}: {$question['body']}";
        $identical = array_keys(array_filter($question['options'], fn (string $option): bool => $option === $question['body']));

        expect(array_keys($question['options']))->toBe(['A', 'B', 'C', 'D', 'E'], $context)
            ->and(array_unique($question['options']))->toHaveCount(5, $context)
            ->and($identical)->toBe([$question['answer']], $context);

        foreach ($question['options'] as $key => $option) {
            if ($key !== $question['answer']) {
                expect(comparisonEditDistance($question['body'], $option))->toBe(1, "{$context} / {$key}: {$option}");
            }
        }
    }
});

it('changes only letters and digits, and never swaps a character for one of another class', function () {
    foreach (comparisonQuestions() as $question) {
        foreach ($question['options'] as $key => $option) {
            $context = "seed {$question['seed']}: {$question['body']} / {$key}: {$option}";
            $isTextKind = in_array($question['kind'], ['nama', 'alamat', 'tanggal'], true);

            expect(preg_replace('/[\p{L}\p{N}]/u', '', $option))->toBe(preg_replace('/[\p{L}\p{N}]/u', '', $question['body']), $context);

            if (mb_strlen($option) !== mb_strlen($question['body'])) {
                // A dropped or doubled character is always a lowercase letter, and only in names, addresses and dates.
                expect($isTextKind)->toBeTrue($context)
                    ->and(preg_replace('/[a-z]/', '', $option))->toBe(preg_replace('/[a-z]/', '', $question['body']), $context);

                continue;
            }

            foreach (mb_str_split($option) as $index => $character) {
                $original = mb_substr($question['body'], $index, 1);
                if ($character !== $original) {
                    expect(comparisonCharacterClass($character))->toBe(comparisonCharacterClass($original), $context);
                }
            }
        }
    }
});

it('keeps phone numbers, account numbers, codes and amounts the same length', function () {
    foreach (comparisonQuestions() as $question) {
        if (in_array($question['kind'], ['telepon', 'rekening', 'kode', 'nominal'], true)) {
            foreach ($question['options'] as $option) {
                expect(mb_strlen($option))->toBe(mb_strlen($question['body']), "seed {$question['seed']}: {$option}");
            }
        }
    }
});

it('never edits the fixed labels, so no option gives itself away without comparing', function () {
    $labels = [
        'alamat' => '/^Jl\. .+ No\. \d+, /',
        'telepon' => '/^08\d{2}-/',
        'nominal' => '/^Rp \d/',
        'tanggal' => '/^\w+, \d+ \w+ \d{4} pukul \d{2}\.\d{2}$/',
    ];

    foreach (comparisonQuestions() as $question) {
        if (isset($labels[$question['kind']])) {
            foreach ($question['options'] as $option) {
                expect($option)->toMatch($labels[$question['kind']], "seed {$question['seed']}: {$option}");
            }
        }
    }
});

it('keeps every edited number possible, so no option gives itself away without comparing', function () {
    $months = ['Januari' => 1, 'Februari' => 2, 'Maret' => 3, 'April' => 4, 'Mei' => 5, 'Juni' => 6, 'Juli' => 7, 'Agustus' => 8, 'September' => 9, 'Oktober' => 10, 'November' => 11, 'Desember' => 12];

    foreach (comparisonQuestions() as $question) {
        foreach ($question['options'] as $option) {
            $context = "seed {$question['seed']}: {$option}";

            match ($question['kind']) {
                'nominal' => expect($option)->toMatch('/^Rp [1-9]/', $context),
                'alamat' => expect($option)->toMatch('/ No\. [1-9]\d*, .+ [1-9]\d{4}$/', $context),
                'tanggal' => (function () use ($question, $option, $months, $context) {
                    preg_match('/ (\w+) \d{4} pukul/', $question['body'], $month);
                    preg_match('/, (\d+) \w+ (\d{4}) pukul (\d{2})\.(\d{2})$/', $option, $parts);

                    expect($parts[1])->not->toStartWith('0', $context)
                        ->and(checkdate($months[$month[1]], (int) $parts[1], (int) $parts[2]))->toBeTrue($context)
                        ->and($parts[2])->toStartWith('20', $context)
                        ->and((int) $parts[3])->toBeLessThan(24, $context)
                        ->and((int) $parts[4])->toBeLessThan(60, $context);
                })(),
                default => null,
            };
        }
    }
});

it('writes amounts with any last digits, so a changed ending is not a giveaway', function () {
    $endings = collect(comparisonQuestions(100))
        ->where('kind', 'nominal')
        ->map(fn (array $question): string => substr($question['body'], -2))
        ->unique();

    expect($endings->count())->toBeGreaterThan(50);
});

it('leaves the letters I and O out of codes so they cannot pass for 1 and 0', function () {
    foreach (comparisonQuestions() as $question) {
        if ($question['kind'] === 'kode') {
            expect(implode(' ', $question['options']))->not->toMatch('/[IO]/', "seed {$question['seed']}");
        }
    }
});

it('gives every date its real day of the week', function () {
    $months = ['Januari' => 1, 'Februari' => 2, 'Maret' => 3, 'April' => 4, 'Mei' => 5, 'Juni' => 6, 'Juli' => 7, 'Agustus' => 8, 'September' => 9, 'Oktober' => 10, 'November' => 11, 'Desember' => 12];
    $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    foreach (comparisonQuestions() as $question) {
        if ($question['kind'] === 'tanggal') {
            expect(preg_match('/^(\w+), (\d{1,2}) (\w+) (\d{4}) pukul (\d{2})\.(\d{2})$/', $question['body'], $parts))->toBe(1, $question['body']);
            $date = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $parts[4], $months[$parts[3]], $parts[2]));

            expect($date->format('j'))->toBe($parts[2], $question['body'])
                ->and($parts[1])->toBe($days[(int) $date->format('N')], $question['body'])
                ->and((int) $parts[5])->toBeLessThan(24)
                ->and((int) $parts[6])->toBeLessThan(60);
        }
    }
});

it('spreads the key over all five positions', function () {
    $keys = collect(comparisonQuestions(100))->countBy('answer');

    expect($keys->keys()->sort()->values()->all())->toBe(['A', 'B', 'C', 'D', 'E']);
    foreach ($keys as $key => $total) {
        expect($total / 1400)->toBeGreaterThan(0.1, $key);
    }
});

it('names the key and quotes what changed in every other option', function () {
    foreach (comparisonQuestions(100) as $question) {
        $context = "seed {$question['seed']}: {$question['explanation']}";

        expect($question['explanation'])->toStartWith("Yang sama persis adalah {$question['answer']}.", $context);

        foreach ($question['options'] as $key => $option) {
            if ($key === $question['answer']) {
                continue;
            }

            $originalRuns = comparisonRuns($question['body']);
            $changedRuns = comparisonRuns($option);
            $changedIndexes = array_keys(array_diff_assoc($originalRuns, $changedRuns));

            $quote = "{$key}: \"{$originalRuns[$changedIndexes[0]]}\" tertulis \"{$changedRuns[$changedIndexes[0]]}\"";

            expect($changedIndexes)->toHaveCount(1, $context)
                ->and(str_contains($question['explanation'], $quote))->toBeTrue("{$context} / {$quote}");
        }
    }
});

<?php

namespace App\NumberSeries;

use App\Arithmetic\NumericOptions;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Builds number series questions from a seed. Every term, answer and option is a whole number from 1 to 999.
 */
final class QuestionGenerator
{
    public const PATTERNS = [
        'tambah', 'kali', 'selisih', 'bergantian', 'berselang', 'fibonacci', 'kali-tambah', 'pangkat',
        'prima', 'kali-naik', 'kali-bergantian', 'jumlah-tiga', 'berselang-kali',
    ];

    /** Primes up to the first one above MAX, for the prime pattern. */
    private const PRIMES = [2, 3, 5, 7, 11, 13, 17, 19, 23, 29, 31, 37, 41, 43, 47, 53, 59, 61, 67, 71, 73, 79, 83, 89, 97, 101, 103, 107, 109, 113];

    private const MAX = 999;

    /**
     * Patterns are dealt from a shuffled deck, so every pattern appears before any repeats.
     *
     * @return list<array{pattern: string, body: string, options: array<string, string>, answer: string, explanation: string}>
     */
    public static function questions(int $seed, int $count): array
    {
        $random = new Randomizer(new Xoshiro256StarStar($seed));
        $questions = [];
        $deck = [];

        while (count($questions) < $count) {
            if ($deck === []) {
                $deck = $random->shuffleArray(self::PATTERNS);
            }
            $pattern = array_pop($deck);

            do {
                $question = self::question($random, $pattern);
            } while (isset($questions[$question['body']]));

            $questions[$question['body']] = $question;
        }

        return array_values($questions);
    }

    /**
     * @return array{pattern: string, body: string, options: array<string, string>, answer: string, explanation: string}
     */
    private static function question(Randomizer $random, string $pattern): array
    {
        do {
            [$terms, $answer, $explanation, $mistakes] = match ($pattern) {
                'tambah' => self::constantStep($random),
                'kali' => self::constantRatio($random),
                'selisih' => self::growingStep($random),
                'bergantian' => self::alternatingSteps($random),
                'berselang' => self::interleaved($random),
                'fibonacci' => self::sumOfTwo($random),
                'kali-tambah' => self::multiplyThenAdd($random),
                'pangkat' => self::powers($random),
                'prima' => self::primes($random),
                'kali-naik' => self::growingRatio($random),
                'kali-bergantian' => self::alternatingRatios($random),
                'jumlah-tiga' => self::sumOfThree($random),
                'berselang-kali' => self::interleavedWithProduct($random),
            };
        } while (min([...$terms, $answer]) < 1 || max([...$terms, $answer]) > self::MAX);

        [$options, $key] = NumericOptions::around($random, $answer, $mistakes, self::MAX);

        return [
            'pattern' => $pattern,
            'body' => implode(', ', $terms).', …',
            'options' => array_map('strval', $options),
            'answer' => $key,
            'explanation' => $explanation,
        ];
    }

    /**
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function constantStep(Randomizer $random): array
    {
        $step = $random->getInt(2, 15) * ($random->getInt(1, 4) === 1 ? -1 : 1);
        $start = $step > 0 ? $random->getInt(1, 60) : $random->getInt(80, 250);
        $terms = array_map(fn (int $index): int => $start + $index * $step, range(0, 4));
        $answer = $start + 5 * $step;
        $verb = $step > 0 ? 'bertambah' : 'berkurang';

        return [$terms, $answer, "Setiap suku {$verb} ".abs($step).': '.self::apply($terms[4], $step)." = {$answer}.", [$answer + $step]];
    }

    /**
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function constantRatio(Randomizer $random): array
    {
        $ratio = $random->getInt(2, 3);

        if ($random->getInt(1, 3) === 1) {
            $answer = $random->getInt(1, 6);
            $terms = array_map(fn (int $index): int => $answer * $ratio ** (5 - $index), range(0, 4));

            return [$terms, $answer, "Setiap suku dibagi {$ratio}: {$terms[4]} : {$ratio} = {$answer}.", [2 * $terms[4] - $terms[3], $terms[4] - $ratio, $answer + $ratio]];
        }

        $start = $random->getInt(1, $ratio === 2 ? 30 : 4);
        $terms = array_map(fn (int $index): int => $start * $ratio ** $index, range(0, 4));
        $answer = $start * $ratio ** 5;

        return [$terms, $answer, "Setiap suku dikali {$ratio}: {$terms[4]} × {$ratio} = {$answer}.", [2 * $terms[4] - $terms[3], $terms[4] * ($ratio + 1), $answer + $start]];
    }

    /**
     * The step itself grows by the same amount each time, upwards or downwards.
     *
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function growingStep(Randomizer $random): array
    {
        $increment = $random->getInt(1, 4);
        $first = $random->getInt(1, 8);
        $isFalling = $random->getInt(1, 3) === 1;
        $steps = array_map(fn (int $index): int => ($isFalling ? -1 : 1) * ($first + $index * $increment), range(0, 4));

        $terms = [$isFalling ? $random->getInt(120, 400) : $random->getInt(1, 30)];
        for ($index = 0; $index < 4; $index++) {
            $terms[] = $terms[$index] + $steps[$index];
        }
        $answer = $terms[4] + $steps[4];
        $shownSteps = implode(', ', array_map(self::signed(...), array_slice($steps, 0, 4)));
        $subject = $isFalling ? 'Pengurangnya' : 'Selisihnya';

        return [
            $terms,
            $answer,
            "{$subject} naik {$increment} per langkah: {$shownSteps}, lalu ".self::signed($steps[4]).'. '.self::apply($terms[4], $steps[4])." = {$answer}.",
            [$terms[4] + $steps[3], $answer + ($isFalling ? -$increment : $increment)],
        ];
    }

    /**
     * Two operations take turns: add and subtract, or double and add.
     *
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function alternatingSteps(Randomizer $random): array
    {
        if ($random->getInt(0, 1) === 0) {
            $up = $random->getInt(2, 9);
            do {
                $down = -$random->getInt(1, 9);
            } while (-$down === $up);
            $steps = $random->getInt(0, 1) === 0 ? [$up, $down] : [$down, $up];

            $terms = [$random->getInt(10, 40)];
            for ($index = 0; $index < 5; $index++) {
                $terms[] = $terms[$index] + $steps[$index % 2];
            }
            $answer = $terms[5] + $steps[1];

            return [
                $terms,
                $answer,
                'Polanya bergantian '.self::signed($steps[0]).' lalu '.self::signed($steps[1]).'. Langkah berikutnya '.self::signed($steps[1]).': '.self::apply($terms[5], $steps[1])." = {$answer}.",
                [$terms[5] + $steps[0], $answer + $steps[0]],
            ];
        }

        $offset = $random->getInt(1, 4) * ($random->getInt(0, 1) === 0 ? 1 : -1);
        $terms = [$random->getInt($offset < 0 ? -$offset + 2 : 2, 8)];
        for ($index = 0; $index < 6; $index++) {
            $terms[] = $index % 2 === 0 ? $terms[$index] * 2 : $terms[$index] + $offset;
        }
        $answer = $terms[6] * 2;

        return [
            $terms,
            $answer,
            'Polanya bergantian ×2 lalu '.self::signed($offset).". Langkah berikutnya ×2: {$terms[6]} × 2 = {$answer}.",
            [$terms[6] + $offset, $answer + $offset, $answer - $offset],
        ];
    }

    /**
     * Two arithmetic series woven together; the next term belongs to the second one.
     *
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function interleaved(Randomizer $random): array
    {
        $firstStep = $random->getInt(1, 6) * ($random->getInt(0, 1) === 0 ? 1 : -1);
        do {
            $secondStep = $random->getInt(1, 6) * ($random->getInt(0, 1) === 0 ? 1 : -1);
        } while ($secondStep === $firstStep);
        $firstStart = $firstStep > 0 ? $random->getInt(1, 20) : $random->getInt(30, 60);
        do {
            $secondStart = $secondStep > 0 ? $random->getInt(1, 20) : $random->getInt(30, 60);
        } while ($secondStart === $firstStart);

        $terms = array_map(
            fn (int $index): int => $index % 2 === 0
                ? $firstStart + intdiv($index, 2) * $firstStep
                : $secondStart + intdiv($index, 2) * $secondStep,
            range(0, 6),
        );
        $answer = $secondStart + 3 * $secondStep;
        $first = implode(', ', [$terms[0], $terms[2], $terms[4], $terms[6]]);
        $second = implode(', ', [$terms[1], $terms[3], $terms[5]]);

        return [
            $terms,
            $answer,
            "Ada dua deret yang berselang-seling: {$first} (".self::direction($firstStep).") dan {$second} (".self::direction($secondStep).'). Suku berikutnya milik deret kedua: '.self::apply($terms[5], $secondStep)." = {$answer}.",
            [$firstStart + 4 * $firstStep, $answer + $secondStep],
        ];
    }

    /**
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function sumOfTwo(Randomizer $random): array
    {
        $terms = [$random->getInt(1, 9), $random->getInt(1, 12)];
        for ($index = 2; $index < 6; $index++) {
            $terms[] = $terms[$index - 1] + $terms[$index - 2];
        }
        $answer = $terms[4] + $terms[5];

        return [$terms, $answer, "Setiap suku adalah jumlah dua suku sebelumnya: {$terms[4]} + {$terms[5]} = {$answer}.", [2 * $terms[5] - $terms[4], 2 * $terms[5], $answer + $terms[3]]];
    }

    /**
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function multiplyThenAdd(Randomizer $random): array
    {
        $factor = $random->getInt(2, 3);
        $offset = $random->getInt(1, 3) * ($random->getInt(0, 1) === 0 ? 1 : -1);
        $terms = [$random->getInt($offset < 0 ? -$offset + 2 : 1, 9)];
        for ($index = 1; $index < 5; $index++) {
            $terms[] = $terms[$index - 1] * $factor + $offset;
        }
        $answer = $terms[4] * $factor + $offset;
        $verb = $offset > 0 ? 'ditambah' : 'dikurangi';

        return [
            $terms,
            $answer,
            "Setiap suku dikali {$factor} lalu {$verb} ".abs($offset).': '.self::apply("{$terms[4]} × {$factor}", $offset)." = {$answer}.",
            [$terms[4] * $factor, $terms[4] * $factor - $offset, $answer + $factor],
        ];
    }

    /**
     * Consecutive squares, or now and then consecutive cubes.
     *
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function powers(Randomizer $random): array
    {
        [$base, $power, $symbol, $name] = $random->getInt(1, 4) === 1
            ? [$random->getInt(1, 4), 3, '³', 'pangkat tiga']
            : [$random->getInt(1, 20), 2, '²', 'kuadrat'];

        $terms = array_map(fn (int $index): int => ($base + $index) ** $power, range(0, 4));
        $answer = ($base + 5) ** $power;
        $shown = implode(', ', array_map(fn (int $index): string => ($base + $index).$symbol, range(0, 4)));

        return [
            $terms,
            $answer,
            "Ini bilangan {$name} berurutan: {$shown}. Berikutnya ".($base + 5)."{$symbol} = {$answer}.",
            [2 * $terms[4] - $terms[3], ($base + 6) ** $power],
        ];
    }

    /**
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function primes(Randomizer $random): array
    {
        // Skip runs such as 11, 13, 17, 19, 23, whose gaps alternate (+2, +4) and so also read as a step pattern.
        do {
            $start = $random->getInt(0, count(self::PRIMES) - 6);
            $terms = array_slice(self::PRIMES, $start, 5);
        } while ($terms[2] - $terms[1] === $terms[4] - $terms[3] && $terms[1] - $terms[0] === $terms[3] - $terms[2]);
        $answer = self::PRIMES[$start + 5];
        $skipped = $answer - $terms[4] === 2 ? ($terms[4] + 1).' bukan prima' : ($terms[4] + 1).' sampai '.($answer - 1).' bukan prima';

        return [
            $terms,
            $answer,
            "Ini bilangan prima berurutan, yaitu bilangan yang hanya habis dibagi 1 dan dirinya sendiri. {$skipped}, jadi suku berikutnya = {$answer}.",
            [$terms[4] + 2, $answer + 2, $answer - 2, $answer + 4, 2 * $terms[4] - $terms[3]],
        ];
    }

    /**
     * The multiplier grows by one each step: ×1, ×2, ×3, …
     *
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function growingRatio(Randomizer $random): array
    {
        $start = $random->getInt(1, 8);
        $terms = [$start];
        for ($multiplier = 1; $multiplier <= 4; $multiplier++) {
            $terms[] = $terms[$multiplier - 1] * $multiplier;
        }
        $answer = $terms[4] * 5;

        return [
            $terms,
            $answer,
            "Pengalinya naik satu setiap langkah: ×1, ×2, ×3, ×4, lalu ×5. {$terms[4]} × 5 = {$answer}.",
            [$terms[4] * 4, $terms[4] * 6, $terms[4] * 3, $answer - $terms[3], $answer + $terms[4]],
        ];
    }

    /**
     * Two multipliers taking turns, ×2 and ×3 in either order.
     *
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function alternatingRatios(Randomizer $random): array
    {
        $factors = $random->getInt(0, 1) === 0 ? [2, 3] : [3, 2];
        $terms = [$random->getInt(1, 13)];
        for ($index = 0; $index < 4; $index++) {
            $terms[] = $terms[$index] * $factors[$index % 2];
        }
        $answer = $terms[4] * $factors[0];

        return [
            $terms,
            $answer,
            "Pengalinya bergantian ×{$factors[0]} lalu ×{$factors[1]}. Langkah berikutnya ×{$factors[0]}: {$terms[4]} × {$factors[0]} = {$answer}.",
            [$terms[4] * $factors[1], $terms[4] + $terms[4] - $terms[3], $answer - $terms[3], $terms[4] * ($factors[0] + 1), $answer + $terms[4]],
        ];
    }

    /**
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function sumOfThree(Randomizer $random): array
    {
        // Skip starts such as 1, 3, 5, whose run also has constant third differences and so reads two ways.
        do {
            $terms = [$random->getInt(1, 4), $random->getInt(1, 6), $random->getInt(2, 9)];
            for ($index = 3; $index < 6; $index++) {
                $terms[] = $terms[$index - 1] + $terms[$index - 2] + $terms[$index - 3];
            }
            $differences = $terms;
            $hasConstantDifferences = false;
            for ($order = 1; $order <= 3; $order++) {
                $differences = array_map(fn (int $index): int => $differences[$index + 1] - $differences[$index], range(0, count($differences) - 2));
                $hasConstantDifferences = $hasConstantDifferences || count(array_unique($differences)) === 1;
            }
        } while ($hasConstantDifferences);
        $answer = $terms[3] + $terms[4] + $terms[5];

        return [
            $terms,
            $answer,
            "Setiap suku adalah jumlah tiga suku sebelumnya: {$terms[3]} + {$terms[4]} + {$terms[5]} = {$answer}.",
            [$terms[4] + $terms[5], $answer - $terms[2], 2 * $terms[5], $answer + $terms[2], $answer + $terms[3]],
        ];
    }

    /**
     * An adding series and a doubling or tripling series woven together; the next term belongs to the first one.
     *
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function interleavedWithProduct(Randomizer $random): array
    {
        $step = $random->getInt(2, 9);
        $factor = $random->getInt(2, 3);
        $addingStart = $random->getInt(1, 20);
        $adding = array_map(fn (int $index): int => $addingStart + $index * $step, range(0, 4));
        $multiplyingStart = $random->getInt(1, $factor === 2 ? 12 : 3);
        $multiplying = array_map(fn (int $index): int => $multiplyingStart * $factor ** $index, range(0, 4));

        // Either series may sit on the even positions; the answer always continues the even one.
        $multipliesFirst = $random->getInt(0, 1) === 1;
        [$first, $second] = $multipliesFirst ? [$multiplying, $adding] : [$adding, $multiplying];
        $terms = [];
        for ($index = 0; $index < 4; $index++) {
            array_push($terms, $first[$index], $second[$index]);
        }
        $answer = $first[4];
        $shownFirst = implode(', ', array_slice($first, 0, 4));
        $shownSecond = implode(', ', array_slice($second, 0, 4));
        [$firstRule, $secondRule] = $multipliesFirst ? ["dikali {$factor}", "bertambah {$step}"] : ["bertambah {$step}", "dikali {$factor}"];
        $calculation = $multipliesFirst ? "{$first[3]} × {$factor} = {$answer}." : self::apply($first[3], $step)." = {$answer}.";

        return [
            $terms,
            $answer,
            "Ada dua deret yang berselang-seling: {$shownFirst} ({$firstRule}) dan {$shownSecond} ({$secondRule}). Suku berikutnya milik deret pertama: {$calculation}",
            [$second[4], $first[3] + $second[3], $answer + ($multipliesFirst ? $first[3] : $step)],
        ];
    }

    private static function signed(int $value): string
    {
        return $value < 0 ? '−'.abs($value) : "+{$value}";
    }

    private static function apply(int|string $value, int $step): string
    {
        return $step < 0 ? "{$value} − ".abs($step) : "{$value} + {$step}";
    }

    private static function direction(int $step): string
    {
        return $step < 0 ? 'turun '.abs($step) : "naik {$step}";
    }
}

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
    public const PATTERNS = ['tambah', 'kali', 'selisih', 'bergantian', 'berselang', 'fibonacci', 'kali-tambah', 'pangkat'];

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

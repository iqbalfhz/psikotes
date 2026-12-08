<?php

namespace App\NumberSeries;

use App\Arithmetic\NumericOptions;
use App\Arithmetic\QuestionDeck;
use App\Support\Chance;
use Closure;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Builds number series questions from a seed. Every term, answer and option is a whole number from 1 to MAX_VALUE.
 */
final class QuestionGenerator
{
    public const PATTERNS = [
        'tambah', 'kali', 'selisih', 'bergantian', 'berselang', 'fibonacci', 'kali-tambah', 'pangkat',
        'prima', 'kali-naik', 'kali-bergantian', 'jumlah-tiga', 'berselang-kali',
    ];

    /** Primes up to the first one above MAX_VALUE, for the prime pattern. */
    private const PRIMES = [2, 3, 5, 7, 11, 13, 17, 19, 23, 29, 31, 37, 41, 43, 47, 53, 59, 61, 67, 71, 73, 79, 83, 89, 97, 101, 103, 107, 109, 113];

    private const MAX_VALUE = 999;

    /** Terms shown before the blank; patterns that need longer runs say so where they build them. */
    private const SHOWN_TERMS = 5;

    /**
     * @return list<array{pattern: string, body: string, options: array<string, string>, answer: string, explanation: string}>
     */
    public static function questions(int $seed, int $count): array
    {
        $random = new Randomizer(new Xoshiro256StarStar($seed));

        return QuestionDeck::deal($random, self::PATTERNS, $count, fn (string $pattern): array => self::question($random, $pattern));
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
        } while (min([...$terms, $answer]) < 1 || max([...$terms, $answer]) > self::MAX_VALUE);

        [$options, $key] = NumericOptions::around($random, $answer, $mistakes, self::MAX_VALUE);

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
        $step = $random->getInt(2, 15) * (Chance::oneIn($random, 4) ? -1 : 1);
        $start = $step > 0 ? $random->getInt(1, 60) : $random->getInt(80, 250);
        $terms = array_map(fn (int $index): int => $start + $index * $step, range(0, self::SHOWN_TERMS - 1));
        $last = end($terms);
        $answer = $last + $step;
        $verb = $step > 0 ? 'bertambah' : 'berkurang';

        return [$terms, $answer, "Setiap suku {$verb} ".abs($step).': '.self::stepExpression($last, $step)." = {$answer}.", [$answer + $step]];
    }

    /**
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function constantRatio(Randomizer $random): array
    {
        $ratio = $random->getInt(2, 3);

        if (Chance::oneIn($random, 3)) {
            $answer = $random->getInt(1, 6);
            $terms = array_map(fn (int $index): int => $answer * $ratio ** (self::SHOWN_TERMS - $index), range(0, self::SHOWN_TERMS - 1));
            [$beforeLast, $last] = array_slice($terms, -2);

            return [$terms, $answer, "Setiap suku dibagi {$ratio}: {$last} : {$ratio} = {$answer}.", [2 * $last - $beforeLast, $last - $ratio, $answer + $ratio]];
        }

        $start = $random->getInt(1, $ratio === 2 ? 30 : 4);
        $terms = array_map(fn (int $index): int => $start * $ratio ** $index, range(0, self::SHOWN_TERMS - 1));
        [$beforeLast, $last] = array_slice($terms, -2);
        $answer = $last * $ratio;

        return [$terms, $answer, "Setiap suku dikali {$ratio}: {$last} × {$ratio} = {$answer}.", [2 * $last - $beforeLast, $last * ($ratio + 1), $answer + $start]];
    }

    /**
     * The step itself grows by the same amount each time, upwards or downwards.
     *
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function growingStep(Randomizer $random): array
    {
        $increment = $random->getInt(1, 4);
        $firstStep = $random->getInt(1, 8);
        $isFalling = Chance::oneIn($random, 3);
        // One step between each pair of shown terms, plus the step to the answer.
        $steps = array_map(fn (int $index): int => ($isFalling ? -1 : 1) * ($firstStep + $index * $increment), range(0, self::SHOWN_TERMS - 1));
        $shownSteps = array_slice($steps, 0, -1);
        [$lastShownStep, $nextStep] = array_slice($steps, -2);

        $start = $isFalling ? $random->getInt(120, 400) : $random->getInt(1, 30);
        $terms = self::sequence($start, self::SHOWN_TERMS, fn (int $previous, int $index): int => $previous + $steps[$index]);
        $last = end($terms);
        $answer = $last + $nextStep;
        $shownStepsText = implode(', ', array_map(self::signedNumber(...), $shownSteps));
        $subject = $isFalling ? 'Pengurangnya' : 'Selisihnya';

        return [
            $terms,
            $answer,
            "{$subject} naik {$increment} per langkah: {$shownStepsText}, lalu ".self::signedNumber($nextStep).'. '.self::stepExpression($last, $nextStep)." = {$answer}.",
            [$last + $lastShownStep, $answer + ($isFalling ? -$increment : $increment)],
        ];
    }

    /**
     * Two operations take turns: add and subtract, or double and add.
     *
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function alternatingSteps(Randomizer $random): array
    {
        return Chance::coinFlip($random) ? self::addAndSubtract($random) : self::doubleAndAdd($random);
    }

    /**
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function addAndSubtract(Randomizer $random): array
    {
        $up = $random->getInt(2, 9);
        do {
            $down = -$random->getInt(1, 9);
        } while (-$down === $up);
        $steps = Chance::coinFlip($random) ? [$up, $down] : [$down, $up];

        // Six terms, so the first step is seen three times and the second twice; the answer takes the second.
        $terms = self::sequence($random->getInt(10, 40), 6, fn (int $previous, int $index): int => $previous + $steps[$index % 2]);
        $last = end($terms);
        $answer = $last + $steps[1];

        return [
            $terms,
            $answer,
            'Polanya bergantian '.self::signedNumber($steps[0]).' lalu '.self::signedNumber($steps[1]).'. Langkah berikutnya '.self::signedNumber($steps[1]).': '.self::stepExpression($last, $steps[1])." = {$answer}.",
            [$last + $steps[0], $answer + $steps[0]],
        ];
    }

    /**
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function doubleAndAdd(Randomizer $random): array
    {
        $offset = $random->getInt(1, 4) * Chance::sign($random);
        $start = $random->getInt($offset < 0 ? -$offset + 2 : 2, 8);
        // Seven terms, so the doubling is seen three times and the answer is the next doubling.
        $terms = self::sequence($start, 7, fn (int $previous, int $index): int => $index % 2 === 0 ? $previous * 2 : $previous + $offset);
        $last = end($terms);
        $answer = $last * 2;

        return [
            $terms,
            $answer,
            'Polanya bergantian ×2 lalu '.self::signedNumber($offset).". Langkah berikutnya ×2: {$last} × 2 = {$answer}.",
            [$last + $offset, $answer + $offset, $answer - $offset],
        ];
    }

    /**
     * Two arithmetic series woven together; the next term belongs to the second one.
     *
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function interleaved(Randomizer $random): array
    {
        $firstStep = $random->getInt(1, 6) * Chance::sign($random);
        do {
            $secondStep = $random->getInt(1, 6) * Chance::sign($random);
        } while ($secondStep === $firstStep);
        $firstStart = $firstStep > 0 ? $random->getInt(1, 20) : $random->getInt(30, 60);
        do {
            $secondStart = $secondStep > 0 ? $random->getInt(1, 20) : $random->getInt(30, 60);
        } while ($secondStart === $firstStart);

        // Four terms of the first series on the even positions and three of the second on the odd ones.
        $first = array_map(fn (int $index): int => $firstStart + $index * $firstStep, range(0, 3));
        $second = array_map(fn (int $index): int => $secondStart + $index * $secondStep, range(0, 2));
        $terms = self::weave($first, $second);
        $secondLast = end($second);
        $answer = $secondLast + $secondStep;

        return [
            $terms,
            $answer,
            'Ada dua deret yang berselang-seling: '.implode(', ', $first).' ('.self::directionText($firstStep).') dan '.implode(', ', $second).' ('.self::directionText($secondStep).'). Suku berikutnya milik deret kedua: '.self::stepExpression($secondLast, $secondStep)." = {$answer}.",
            [end($first) + $firstStep, $answer + $secondStep],
        ];
    }

    /**
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function sumOfTwo(Randomizer $random): array
    {
        $terms = [$random->getInt(1, 9), $random->getInt(1, 12)];
        // Six terms, so the sum rule is seen four times.
        while (count($terms) < 6) {
            [$beforeLast, $last] = array_slice($terms, -2);
            $terms[] = $beforeLast + $last;
        }
        [$thirdLast, $beforeLast, $last] = array_slice($terms, -3);
        $answer = $beforeLast + $last;

        return [$terms, $answer, "Setiap suku adalah jumlah dua suku sebelumnya: {$beforeLast} + {$last} = {$answer}.", [2 * $last - $beforeLast, 2 * $last, $answer + $thirdLast]];
    }

    /**
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function multiplyThenAdd(Randomizer $random): array
    {
        $factor = $random->getInt(2, 3);
        $offset = $random->getInt(1, 3) * Chance::sign($random);
        $start = $random->getInt($offset < 0 ? -$offset + 2 : 1, 9);
        $terms = self::sequence($start, self::SHOWN_TERMS, fn (int $previous): int => $previous * $factor + $offset);
        $last = end($terms);
        $answer = $last * $factor + $offset;
        $verb = $offset > 0 ? 'ditambah' : 'dikurangi';

        return [
            $terms,
            $answer,
            "Setiap suku dikali {$factor} lalu {$verb} ".abs($offset).': '.self::stepExpression("{$last} × {$factor}", $offset)." = {$answer}.",
            [$last * $factor, $last * $factor - $offset, $answer + $factor],
        ];
    }

    /**
     * Consecutive squares, or now and then consecutive cubes.
     *
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function powers(Randomizer $random): array
    {
        [$base, $power, $symbol, $name] = Chance::oneIn($random, 4)
            ? [$random->getInt(1, 4), 3, '³', 'pangkat tiga']
            : [$random->getInt(1, 20), 2, '²', 'kuadrat'];

        $bases = range($base, $base + self::SHOWN_TERMS - 1);
        $terms = array_map(fn (int $shownBase): int => $shownBase ** $power, $bases);
        [$beforeLast, $last] = array_slice($terms, -2);
        $nextBase = $base + self::SHOWN_TERMS;
        $answer = $nextBase ** $power;
        $shown = implode(', ', array_map(fn (int $shownBase): string => $shownBase.$symbol, $bases));

        return [
            $terms,
            $answer,
            "Ini bilangan {$name} berurutan: {$shown}. Berikutnya {$nextBase}{$symbol} = {$answer}.",
            [2 * $last - $beforeLast, ($nextBase + 1) ** $power],
        ];
    }

    /**
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function primes(Randomizer $random): array
    {
        // Skip runs such as 11, 13, 17, 19, 23, whose gaps alternate (+2, +4) and so also read as a step pattern.
        do {
            $start = $random->getInt(0, count(self::PRIMES) - self::SHOWN_TERMS - 1);
            $terms = array_slice(self::PRIMES, $start, self::SHOWN_TERMS);
            $gaps = self::differences($terms);
        } while ($gaps[1] === $gaps[3] && $gaps[0] === $gaps[2]);
        [$beforeLast, $last] = array_slice($terms, -2);
        $answer = self::PRIMES[$start + self::SHOWN_TERMS];
        $skipped = $answer - $last === 2 ? ($last + 1).' bukan prima' : ($last + 1).' sampai '.($answer - 1).' bukan prima';

        return [
            $terms,
            $answer,
            "Ini bilangan prima berurutan, yaitu bilangan yang hanya habis dibagi 1 dan dirinya sendiri. {$skipped}, jadi suku berikutnya = {$answer}.",
            [$last + 2, $answer + 2, $answer - 2, $answer + 4, 2 * $last - $beforeLast],
        ];
    }

    /**
     * The multiplier grows by one each step: ×1, ×2, ×3, …
     *
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function growingRatio(Randomizer $random): array
    {
        $terms = self::sequence($random->getInt(1, 8), self::SHOWN_TERMS, fn (int $previous, int $index): int => $previous * ($index + 1));
        [$beforeLast, $last] = array_slice($terms, -2);
        $nextMultiplier = self::SHOWN_TERMS;
        $answer = $last * $nextMultiplier;
        $shownMultipliers = implode(', ', array_map(fn (int $multiplier): string => "×{$multiplier}", range(1, $nextMultiplier - 1)));

        return [
            $terms,
            $answer,
            "Pengalinya naik satu setiap langkah: {$shownMultipliers}, lalu ×{$nextMultiplier}. {$last} × {$nextMultiplier} = {$answer}.",
            [$last * ($nextMultiplier - 1), $last * ($nextMultiplier + 1), $last * ($nextMultiplier - 2), $answer - $beforeLast, $answer + $last],
        ];
    }

    /**
     * Two multipliers taking turns, ×2 and ×3 in either order.
     *
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function alternatingRatios(Randomizer $random): array
    {
        $factors = Chance::coinFlip($random) ? [2, 3] : [3, 2];
        $terms = self::sequence($random->getInt(1, 13), self::SHOWN_TERMS, fn (int $previous, int $index): int => $previous * $factors[$index % 2]);
        [$beforeLast, $last] = array_slice($terms, -2);
        $answer = $last * $factors[0];

        return [
            $terms,
            $answer,
            "Pengalinya bergantian ×{$factors[0]} lalu ×{$factors[1]}. Langkah berikutnya ×{$factors[0]}: {$last} × {$factors[0]} = {$answer}.",
            [$last * $factors[1], $last + $last - $beforeLast, $answer - $beforeLast, $last * ($factors[0] + 1), $answer + $last],
        ];
    }

    /**
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function sumOfThree(Randomizer $random): array
    {
        // Skip starts such as 1, 3, 5, whose run also has constant differences up to the third order and so reads two ways.
        do {
            $terms = [$random->getInt(1, 4), $random->getInt(1, 6), $random->getInt(2, 9)];
            // Six terms, so the sum rule is seen three times.
            while (count($terms) < 6) {
                $terms[] = array_sum(array_slice($terms, -3));
            }
        } while (self::hasConstantDifferences($terms, upToOrder: 3));
        [$fourthLast, $thirdLast, $beforeLast, $last] = array_slice($terms, -4);
        $answer = $thirdLast + $beforeLast + $last;

        return [
            $terms,
            $answer,
            "Setiap suku adalah jumlah tiga suku sebelumnya: {$thirdLast} + {$beforeLast} + {$last} = {$answer}.",
            [$beforeLast + $last, $answer - $fourthLast, 2 * $last, $answer + $fourthLast, $answer + $thirdLast],
        ];
    }

    /**
     * An adding series and a doubling or tripling series woven together; the next term belongs to the first one.
     *
     * @return array{0: list<int>, 1: int, 2: string, 3: list<int>}
     */
    private static function interleavedWithProduct(Randomizer $random): array
    {
        // Each series shows four terms; a fifth is computed as its next term.
        $shownPerSeries = 4;
        $step = $random->getInt(2, 9);
        $factor = $random->getInt(2, 3);
        $addingStart = $random->getInt(1, 20);
        $adding = array_map(fn (int $index): int => $addingStart + $index * $step, range(0, $shownPerSeries));
        $multiplyingStart = $random->getInt(1, $factor === 2 ? 12 : 3);
        $multiplying = array_map(fn (int $index): int => $multiplyingStart * $factor ** $index, range(0, $shownPerSeries));

        // Either series may sit on the even positions; the answer always continues the even one.
        $multipliesFirst = ! Chance::coinFlip($random);
        [$first, $second] = $multipliesFirst ? [$multiplying, $adding] : [$adding, $multiplying];
        $shownFirst = array_slice($first, 0, $shownPerSeries);
        $shownSecond = array_slice($second, 0, $shownPerSeries);
        $terms = self::weave($shownFirst, $shownSecond);
        $firstLast = end($shownFirst);
        $answer = $first[$shownPerSeries];
        [$firstRule, $secondRule] = $multipliesFirst ? ["dikali {$factor}", "bertambah {$step}"] : ["bertambah {$step}", "dikali {$factor}"];
        $calculation = $multipliesFirst ? "{$firstLast} × {$factor} = {$answer}." : self::stepExpression($firstLast, $step)." = {$answer}.";

        return [
            $terms,
            $answer,
            'Ada dua deret yang berselang-seling: '.implode(', ', $shownFirst)." ({$firstRule}) dan ".implode(', ', $shownSecond)." ({$secondRule}). Suku berikutnya milik deret pertama: {$calculation}",
            [$second[$shownPerSeries], $firstLast + end($shownSecond), $answer + ($multipliesFirst ? $firstLast : $step)],
        ];
    }

    /**
     * Terms built one from the previous, starting at $start.
     *
     * @param  Closure(int, int): int  $next  Gets the previous term and the step index from 0.
     * @return list<int>
     */
    private static function sequence(int $start, int $termCount, Closure $next): array
    {
        $terms = [$start];
        for ($index = 0; $index < $termCount - 1; $index++) {
            $terms[] = $next($terms[$index], $index);
        }

        return $terms;
    }

    /**
     * The first series on the even positions and the second on the odd ones.
     *
     * @param  list<int>  $first
     * @param  list<int>  $second
     * @return list<int>
     */
    private static function weave(array $first, array $second): array
    {
        $terms = [];
        foreach ($first as $index => $term) {
            $terms[] = $term;
            if (isset($second[$index])) {
                $terms[] = $second[$index];
            }
        }

        return $terms;
    }

    /**
     * @param  list<int>  $values
     * @return list<int>
     */
    private static function differences(array $values): array
    {
        return array_map(fn (int $index): int => $values[$index + 1] - $values[$index], range(0, count($values) - 2));
    }

    /**
     * @param  list<int>  $terms
     */
    private static function hasConstantDifferences(array $terms, int $upToOrder): bool
    {
        $differences = $terms;
        for ($order = 1; $order <= $upToOrder; $order++) {
            $differences = self::differences($differences);
            if (count(array_unique($differences)) === 1) {
                return true;
            }
        }

        return false;
    }

    private static function signedNumber(int $value): string
    {
        return $value < 0 ? '−'.abs($value) : "+{$value}";
    }

    /**
     * "value + step" or "value − |step|", as written in an explanation.
     */
    private static function stepExpression(int|string $value, int $step): string
    {
        return $step < 0 ? "{$value} − ".abs($step) : "{$value} + {$step}";
    }

    private static function directionText(int $step): string
    {
        return $step < 0 ? 'turun '.abs($step) : "naik {$step}";
    }
}

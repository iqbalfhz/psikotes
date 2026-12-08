<?php

namespace App\Arithmetic;

use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Builds mental arithmetic questions from a seed, written in Indonesian notation (× and : for division,
 * decimal comma, thousands dot). Every answer is a positive whole number.
 */
final class QuestionGenerator
{
    public const KINDS = ['tambah', 'kurang', 'kali', 'bagi', 'persen', 'pecahan', 'desimal', 'kuadrat', 'kurung', 'campuran', 'akar', 'pangkat-tiga', 'kurung-ganda'];

    private const MAX = 9999;

    /**
     * Fractions in lowest terms, as [numerator, denominator].
     */
    private const FRACTIONS = [[1, 3], [2, 3], [1, 4], [3, 4], [1, 5], [2, 5], [3, 5], [4, 5], [1, 6], [5, 6], [1, 8], [3, 8], [5, 8], [7, 8]];

    /**
     * Kinds are dealt from a shuffled deck, so every kind appears before any repeats.
     *
     * @return list<array{kind: string, body: string, options: array<string, string>, answer: string, explanation: string}>
     */
    public static function questions(int $seed, int $count): array
    {
        $random = new Randomizer(new Xoshiro256StarStar($seed));
        $questions = [];
        $deck = [];

        while (count($questions) < $count) {
            if ($deck === []) {
                $deck = $random->shuffleArray(self::KINDS);
            }
            $kind = array_pop($deck);

            do {
                $question = self::question($random, $kind);
            } while (isset($questions[$question['body']]));

            $questions[$question['body']] = $question;
        }

        return array_values($questions);
    }

    /**
     * @return array{kind: string, body: string, options: array<string, string>, answer: string, explanation: string}
     */
    private static function question(Randomizer $random, string $kind): array
    {
        [$expression, $answer, $explanation, $mistakes] = match ($kind) {
            'tambah' => self::addition($random),
            'kurang' => self::subtraction($random),
            'kali' => self::multiplication($random),
            'bagi' => self::division($random),
            'persen' => self::percentage($random),
            'pecahan' => self::fraction($random),
            'desimal' => self::decimal($random),
            'kuadrat' => self::squares($random),
            'kurung' => self::brackets($random),
            'campuran' => self::mixedOperations($random),
            'akar' => self::squareRoot($random),
            'pangkat-tiga' => self::cubes($random),
            'kurung-ganda' => self::doubleBrackets($random),
        };

        [$options, $key] = NumericOptions::around($random, $answer, $mistakes, self::MAX);

        return [
            'kind' => $kind,
            'body' => "{$expression} = …",
            'options' => array_map(self::number(...), $options),
            'answer' => $key,
            'explanation' => $explanation,
        ];
    }

    /**
     * A carry from the ones: add the tens first, then the ones.
     *
     * @return array{0: string, 1: int, 2: string, 3: list<int>}
     */
    private static function addition(Randomizer $random): array
    {
        do {
            $first = $random->getInt(0, 1) === 0 ? $random->getInt(25, 89) : $random->getInt(101, 899);
            $second = $random->getInt(13, 89);
        } while ($second % 10 === 0 || $first % 10 + $second % 10 < 10);

        $tens = $second - $second % 10;
        $answer = $first + $second;
        $explanation = self::number($first).' + '.$tens.' = '.self::number($first + $tens).', lalu '.self::number($first + $tens).' + '.($second % 10).' = '.self::number($answer).'.';

        return [self::number($first).' + '.$second, $answer, $explanation, [$answer - 10, $answer + 10]];
    }

    /**
     * Either subtract a rounded number and add the difference back, or take 1.000 apart by hundreds.
     *
     * @return array{0: string, 1: int, 2: string, 3: list<int>}
     */
    private static function subtraction(Randomizer $random): array
    {
        if ($random->getInt(1, 4) === 1) {
            do {
                $second = $random->getInt(101, 899);
            } while ($second % 100 === 0 || $second % 10 === 0);
            $hundreds = $second - $second % 100;
            $answer = 1000 - $second;
            $explanation = "1.000 − {$hundreds} = ".(1000 - $hundreds).', lalu '.(1000 - $hundreds).' − '.($second % 100).' = '.$answer.'.';

            return ["1.000 − {$second}", $answer, $explanation, [$answer + 10, $answer - 10, 1100 - $second]];
        }

        do {
            $first = $random->getInt(101, 999);
            $second = $random->getInt(13, 98);
        } while ($second % 10 === 0 || $first % 10 >= $second % 10);

        $rounded = $second + 10 - $second % 10;
        $back = $rounded - $second;
        $answer = $first - $second;
        $explanation = "{$first} − {$rounded} = ".($first - $rounded).", lalu tambahkan kembali {$back}: ".($first - $rounded)." + {$back} = {$answer}.";

        return ["{$first} − {$second}", $answer, $explanation, [$answer + 10, $answer - 10, $first - $rounded - $back]];
    }

    /**
     * @return array{0: string, 1: int, 2: string, 3: list<int>}
     */
    private static function multiplication(Randomizer $random): array
    {
        if ($random->getInt(1, 3) === 1) {
            $first = $random->getInt(12, 89);
            $answer = $first * 11;
            $explanation = "{$first} × 10 = ".($first * 10).', lalu '.($first * 10)." + {$first} = {$answer}.";

            return ["{$first} × 11", $answer, $explanation, [$first * 10, $answer + 10, $answer - 10]];
        }

        do {
            $first = $random->getInt(12, 49);
        } while ($first % 10 === 0);
        $second = $random->getInt(3, 9);
        $tens = $first - $first % 10;
        $answer = $first * $second;
        $explanation = "{$tens} × {$second} = ".($tens * $second).' dan '.($first % 10)." × {$second} = ".($first % 10 * $second).', jadi '.($tens * $second).' + '.($first % 10 * $second)." = {$answer}.";

        return ["{$first} × {$second}", $answer, $explanation, [$answer + $second, $answer - $second, $tens * $second + $first % 10]];
    }

    /**
     * @return array{0: string, 1: int, 2: string, 3: list<int>}
     */
    private static function division(Randomizer $random): array
    {
        $divisor = $random->getInt(3, 15);
        $answer = $random->getInt(6, 30);
        $dividend = $divisor * $answer;

        return ["{$dividend} : {$divisor}", $answer, "{$divisor} × {$answer} = {$dividend}, jadi {$dividend} : {$divisor} = {$answer}.", [$answer + 1, $answer - 1, $answer + 10]];
    }

    /**
     * @return array{0: string, 1: int, 2: string, 3: list<int>}
     */
    private static function percentage(Randomizer $random): array
    {
        $percent = [5, 10, 15, 20, 25, 50, 75][$random->getInt(0, 6)];
        $whole = match ($percent) {
            10 => 10 * $random->getInt(4, 99),
            20 => 10 * $random->getInt(4, 50),
            25, 75 => 4 * $random->getInt(10, 100),
            50 => 2 * $random->getInt(15, 199),
            5, 15 => 20 * $random->getInt(2, 30),
        };
        $answer = intdiv($whole * $percent, 100);
        $tenth = intdiv($whole, 10);
        $quarter = intdiv($whole, 4);
        $shownWhole = self::number($whole);

        $explanation = match ($percent) {
            10 => "10% sama dengan sepersepuluh: {$shownWhole} : 10 = {$answer}.",
            20 => "10% dari {$shownWhole} = {$tenth}, jadi 20% = 2 × {$tenth} = {$answer}.",
            25 => "25% sama dengan seperempat: {$shownWhole} : 4 = {$answer}.",
            50 => "50% sama dengan setengah: {$shownWhole} : 2 = {$answer}.",
            75 => "75% sama dengan tiga perempat: {$shownWhole} : 4 = {$quarter}, lalu {$quarter} × 3 = {$answer}.",
            15 => "10% dari {$shownWhole} = {$tenth} dan 5% dari {$shownWhole} = ".intdiv($tenth, 2).', jadi 15% = '.$tenth.' + '.intdiv($tenth, 2)." = {$answer}.",
            5 => "10% dari {$shownWhole} = {$tenth}, jadi 5% = {$tenth} : 2 = {$answer}.",
        };

        return ["{$percent}% dari {$shownWhole}", $answer, $explanation, [$tenth, $quarter, $answer + $tenth, $answer * 2]];
    }

    /**
     * @return array{0: string, 1: int, 2: string, 3: list<int>}
     */
    private static function fraction(Randomizer $random): array
    {
        [$numerator, $denominator] = self::FRACTIONS[$random->getInt(0, count(self::FRACTIONS) - 1)];
        $part = $random->getInt(6, 40);
        $whole = $denominator * $part;
        $answer = $numerator * $part;

        if ($numerator === 1) {
            return ["1/{$denominator} dari {$whole}", $answer, "{$whole} : {$denominator} = {$answer}.", [$answer + 1, $answer - 1, $answer * 2]];
        }

        return [
            "{$numerator}/{$denominator} × {$whole}",
            $answer,
            "{$whole} : {$denominator} = {$part}, lalu {$part} × {$numerator} = {$answer}.",
            [$part, $answer + $part, $answer - $part],
        ];
    }

    /**
     * @return array{0: string, 1: int, 2: string, 3: list<int>}
     */
    private static function decimal(Randomizer $random): array
    {
        $variant = $random->getInt(1, 3);

        if ($variant === 2) {
            $even = 2 * $random->getInt(3, 49);
            $half = intdiv($even, 2);
            $answer = 2 * $even + $half;

            return ["2,5 × {$even}", $answer, "2 × {$even} = ".(2 * $even)." dan 0,5 × {$even} = {$half}, jadi ".(2 * $even)." + {$half} = {$answer}.", [2 * $even, 3 * $even, $answer + 5]];
        }

        $even = 2 * $random->getInt(6, 99);
        $half = intdiv($even, 2);

        return $variant === 1
            ? ["0,5 × {$even}", $half, "Mengalikan dengan 0,5 sama dengan membagi dua: {$even} : 2 = {$half}.", [$even * 2, $half + 5, $half - 5]]
            : ["{$even} : 0,5", $even * 2, "Membagi dengan 0,5 sama dengan mengalikan dua: {$even} × 2 = ".($even * 2).'.', [$half, $even * 2 + 10, $even * 2 - 10]];
    }

    /**
     * @return array{0: string, 1: int, 2: string, 3: list<int>}
     */
    private static function squares(Randomizer $random): array
    {
        $first = $random->getInt(6, 15);
        $second = $random->getInt(2, $first - 1);
        $isDifference = $random->getInt(0, 1) === 0;
        $answer = $isDifference ? $first ** 2 - $second ** 2 : $first ** 2 + $second ** 2;
        $operator = $isDifference ? '−' : '+';

        return [
            "{$first}² {$operator} {$second}²",
            $answer,
            "{$first}² = ".($first ** 2)." dan {$second}² = ".($second ** 2).', jadi '.($first ** 2)." {$operator} ".($second ** 2)." = {$answer}.",
            [($isDifference ? $first - $second : $first + $second) ** 2, $answer + 10, $answer - 10],
        ];
    }

    /**
     * @return array{0: string, 1: int, 2: string, 3: list<int>}
     */
    private static function brackets(Randomizer $random): array
    {
        if ($random->getInt(0, 1) === 0) {
            $divisor = $random->getInt(3, 9);
            $sum = $divisor * $random->getInt(4, 20);
            $first = $random->getInt(intdiv($sum, 4) + 1, intdiv($sum * 3, 4));
            $second = $sum - $first;
            $answer = intdiv($sum, $divisor);

            return ["({$first} + {$second}) : {$divisor}", $answer, "Kerjakan yang di dalam kurung dulu: {$first} + {$second} = {$sum}, lalu {$sum} : {$divisor} = {$answer}.", [$answer + 1, $answer - 1, $answer + $divisor]];
        }

        $first = $random->getInt(30, 99);
        $second = $random->getInt(11, $first - 5);
        $factor = $random->getInt(3, 9);
        $difference = $first - $second;
        $answer = $difference * $factor;

        return ["({$first} − {$second}) × {$factor}", $answer, "Kerjakan yang di dalam kurung dulu: {$first} − {$second} = {$difference}, lalu {$difference} × {$factor} = {$answer}.", [$first - $second * $factor, $answer + $factor, $answer - $factor]];
    }

    /**
     * No brackets, so the multiplication goes first; working left to right is the planted mistake.
     *
     * @return array{0: string, 1: int, 2: string, 3: list<int>}
     */
    private static function mixedOperations(Randomizer $random): array
    {
        $second = $random->getInt(3, 12);
        $third = $random->getInt(3, 9);
        $product = $second * $third;

        if ($random->getInt(0, 1) === 0) {
            $first = $random->getInt(10, 60);
            $answer = $first + $product;
            [$operator, $leftToRight] = ['+', ($first + $second) * $third];
        } else {
            $first = $product + $random->getInt(5, 60);
            $answer = $first - $product;
            [$operator, $leftToRight] = ['−', ($first - $second) * $third];
        }

        return [
            "{$first} {$operator} {$second} × {$third}",
            $answer,
            "Perkalian dikerjakan sebelum penjumlahan dan pengurangan: {$second} × {$third} = {$product}, lalu {$first} {$operator} {$product} = {$answer}.",
            [$leftToRight, $answer + $third, $answer - $third],
        ];
    }

    /**
     * @return array{0: string, 1: int, 2: string, 3: list<int>}
     */
    private static function squareRoot(Randomizer $random): array
    {
        $root = $random->getInt(6, 20);
        $square = $root ** 2;

        if ($random->getInt(0, 1) === 0) {
            $other = $random->getInt(5, 60);
            $answer = $root + $other;

            return ["√{$square} + {$other}", $answer, "{$root} × {$root} = {$square}, jadi √{$square} = {$root}, lalu {$root} + {$other} = {$answer}.", [$answer + 1, $answer - 1, intdiv($square, 2) + $other]];
        }

        $other = $random->getInt(2, 9);
        $answer = $root * $other;

        return ["√{$square} × {$other}", $answer, "{$root} × {$root} = {$square}, jadi √{$square} = {$root}, lalu {$root} × {$other} = {$answer}.", [($root + 1) * $other, ($root - 1) * $other, $answer + $root]];
    }

    /**
     * @return array{0: string, 1: int, 2: string, 3: list<int>}
     */
    private static function cubes(Randomizer $random): array
    {
        do {
            $first = $random->getInt(3, 9);
            $second = $random->getInt(2, 9);
            $isDifference = $random->getInt(0, 1) === 0;
        } while ($isDifference && $first ** 3 <= $second ** 2);

        $cube = $first ** 3;
        $square = $second ** 2;
        $answer = $isDifference ? $cube - $square : $cube + $square;
        $operator = $isDifference ? '−' : '+';

        return [
            "{$first}³ {$operator} {$second}²",
            $answer,
            "{$first}³ = {$first} × {$first} × {$first} = {$cube} dan {$second}² = {$square}, jadi {$cube} {$operator} {$square} = {$answer}.",
            [$isDifference ? $cube - 2 * $second : $cube + 2 * $second, $isDifference ? $first ** 2 - $square : $first ** 2 + $square, $answer + 10, $answer - 10],
        ];
    }

    /**
     * @return array{0: string, 1: int, 2: string, 3: list<int>}
     */
    private static function doubleBrackets(Randomizer $random): array
    {
        $difference = $random->getInt(3, 9);
        $subtrahend = $random->getInt(2, 9);
        $minuend = $subtrahend + $difference;

        if ($random->getInt(0, 1) === 0) {
            $quotient = $random->getInt(4, 15);
            $sum = $difference * $quotient;
            $first = $random->getInt(intdiv($sum, 4) + 1, intdiv($sum * 3, 4));
            $second = $sum - $first;

            return [
                "({$first} + {$second}) : ({$minuend} − {$subtrahend})",
                $quotient,
                "Kerjakan kedua kurung dulu: {$first} + {$second} = {$sum} dan {$minuend} − {$subtrahend} = {$difference}, lalu {$sum} : {$difference} = {$quotient}.",
                [$quotient + 1, $quotient - 1, $quotient + $difference],
            ];
        }

        $sum = $random->getInt(12, 30);
        $first = $random->getInt(5, $sum - 5);
        $second = $sum - $first;
        $answer = $sum * $difference;

        return [
            "({$first} + {$second}) × ({$minuend} − {$subtrahend})",
            $answer,
            "Kerjakan kedua kurung dulu: {$first} + {$second} = {$sum} dan {$minuend} − {$subtrahend} = {$difference}, lalu {$sum} × {$difference} = {$answer}.",
            [$sum * $minuend - $subtrahend, $answer + $sum, $answer - $sum],
        ];
    }

    private static function number(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }
}

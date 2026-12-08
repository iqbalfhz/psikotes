<?php

namespace App\Kraepelin;

use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * The digit columns of a Kraepelin/Pauli practice sheet and how a filled-in sheet is scored.
 *
 * Each answer is the last digit of the sum of two neighbouring digits, worked from the top down.
 */
final class Sheet
{
    private const MIN_DIGIT = 1;

    private const MAX_DIGIT = 9;

    /**
     * Columns of digits MIN_DIGIT to MAX_DIGIT; the same seed always gives the same sheet.
     *
     * @return list<list<int>>
     */
    public static function columns(int $seed, int $count, int $length): array
    {
        $random = new Randomizer(new Xoshiro256StarStar($seed));

        return array_map(
            fn (): array => array_map(fn (): int => $random->getInt(self::MIN_DIGIT, self::MAX_DIGIT), range(1, $length)),
            range(1, $count),
        );
    }

    /**
     * Score typed answers per column plus the four practice aspects.
     *
     * Speed is the mean number of pairs done per column, accuracy the share of correct answers,
     * range the gap between the best and worst column (smaller is steadier), and trend the mean
     * of the second half of the columns minus the first half (positive means the pace held up).
     *
     * @param  list<list<int>>  $columns
     * @param  array<int, string>  $answers  Digits typed per column, in order.
     * @return array{columns: list<array{attempted: int, correct: int, wrong: int}>, speed: float, errors: int, accuracy: float, range: int, trend: float}
     */
    public static function score(array $columns, array $answers): array
    {
        $perColumn = array_map(
            fn (int $index): array => self::scoreColumn($columns[$index], $answers[$index] ?? ''),
            array_keys($columns),
        );

        $attempted = array_column($perColumn, 'attempted');
        $total = array_sum($attempted);
        $errors = array_sum(array_column($perColumn, 'wrong'));
        $half = intdiv(count($attempted), 2);

        return [
            'columns' => $perColumn,
            'speed' => round($total / count($columns), 1),
            'errors' => $errors,
            'accuracy' => $total === 0 ? 0.0 : round(($total - $errors) / $total * 100, 1),
            'range' => max($attempted) - min($attempted),
            'trend' => round(self::mean(array_slice($attempted, -$half)) - self::mean(array_slice($attempted, 0, $half)), 1),
        ];
    }

    /**
     * Typed digits beyond the last pair of the column are ignored.
     *
     * @param  list<int>  $digits
     * @return array{attempted: int, correct: int, wrong: int}
     */
    private static function scoreColumn(array $digits, string $answer): array
    {
        $typed = array_slice(str_split($answer), 0, count($digits) - 1);
        $correct = 0;

        foreach ($typed as $pair => $digit) {
            if ((int) $digit === self::lastDigit($digits[$pair] + $digits[$pair + 1])) {
                $correct++;
            }
        }

        return ['attempted' => count($typed), 'correct' => $correct, 'wrong' => count($typed) - $correct];
    }

    private static function lastDigit(int $number): int
    {
        return $number % 10;
    }

    /**
     * @param  list<int>  $values
     */
    private static function mean(array $values): float
    {
        return $values === [] ? 0.0 : array_sum($values) / count($values);
    }
}

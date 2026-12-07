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
    /**
     * Columns of digits 1–9; the same seed always gives the same sheet.
     *
     * @return list<list<int>>
     */
    public static function columns(int $seed, int $count, int $length): array
    {
        $random = new Randomizer(new Xoshiro256StarStar($seed));

        return array_map(
            fn (): array => array_map(fn (): int => $random->getInt(1, 9), range(1, $length)),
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
        $perColumn = [];

        foreach ($columns as $index => $digits) {
            $typed = array_slice(str_split($answers[$index] ?? ''), 0, count($digits) - 1);
            $correct = 0;

            foreach ($typed as $pair => $digit) {
                if ((int) $digit === ($digits[$pair] + $digits[$pair + 1]) % 10) {
                    $correct++;
                }
            }

            $perColumn[] = ['attempted' => count($typed), 'correct' => $correct, 'wrong' => count($typed) - $correct];
        }

        $attempted = array_column($perColumn, 'attempted');
        $total = array_sum($attempted);
        $errors = array_sum(array_column($perColumn, 'wrong'));
        $half = intdiv(count($attempted), 2);
        $mean = fn (array $values): float => $values === [] ? 0.0 : array_sum($values) / count($values);

        return [
            'columns' => $perColumn,
            'speed' => round($total / count($columns), 1),
            'errors' => $errors,
            'accuracy' => $total === 0 ? 0.0 : round(($total - $errors) / $total * 100, 1),
            'range' => max($attempted) - min($attempted),
            'trend' => round($mean(array_slice($attempted, -$half)) - $mean(array_slice($attempted, 0, $half)), 1),
        ];
    }
}

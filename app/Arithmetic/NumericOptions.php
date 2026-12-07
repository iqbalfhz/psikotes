<?php

namespace App\Arithmetic;

use Random\Randomizer;

/**
 * Five numeric options A–E in ascending order, shared by the generated number tests.
 */
final class NumericOptions
{
    public const KEYS = ['A', 'B', 'C', 'D', 'E'];

    /**
     * Four distractors around the answer with the answer at a random rank, so neither the order nor the position gives the key away.
     *
     * @param  list<int>  $mistakes  Plausible wrong results, most convincing first; near numbers fill any gap.
     * @return array{0: array<string, int>, 1: string}
     */
    public static function around(Randomizer $random, int $answer, array $mistakes, int $max): array
    {
        $nearby = [];
        for ($offset = 1; $offset <= 6; $offset++) {
            array_push($nearby, $answer + $offset, $answer - $offset);
        }

        $candidates = array_values(array_unique(array_filter(
            [...$mistakes, ...$nearby],
            fn (int $value): bool => $value !== $answer && $value >= 1 && $value <= $max,
        )));
        $below = array_values(array_filter($candidates, fn (int $value): bool => $value < $answer));
        $above = array_values(array_filter($candidates, fn (int $value): bool => $value > $answer));

        $rank = $random->getInt(max(0, 4 - count($above)), min(4, count($below)));
        $values = [...array_slice($below, 0, $rank), $answer, ...array_slice($above, 0, 4 - $rank)];
        sort($values);

        return [array_combine(self::KEYS, $values), self::KEYS[array_search($answer, $values, true)]];
    }
}

<?php

namespace App\Arithmetic;

use App\Models\Question;
use Random\Randomizer;

/**
 * Five numeric options A–E in ascending order, shared by the generated number tests.
 */
final class NumericOptions
{
    /**
     * How far above and below the answer near numbers are taken when the mistakes run out.
     */
    private const NEARBY_SPREAD = 6;

    /**
     * Four distractors around the answer with the answer at a random rank, so neither the order nor the position gives the key away.
     *
     * @param  list<int>  $mistakes  Plausible wrong results, most convincing first; near numbers fill any gap.
     * @return array{0: array<string, int>, 1: string}
     */
    public static function around(Randomizer $random, int $answer, array $mistakes, int $max): array
    {
        $distractorCount = count(Question::OPTION_KEYS) - 1;
        $nearby = [];
        for ($offset = 1; $offset <= self::NEARBY_SPREAD; $offset++) {
            array_push($nearby, $answer + $offset, $answer - $offset);
        }

        $candidates = array_values(array_unique(array_filter(
            [...$mistakes, ...$nearby],
            fn (int $value): bool => $value !== $answer && $value >= 1 && $value <= $max,
        )));
        $below = array_values(array_filter($candidates, fn (int $value): bool => $value < $answer));
        $above = array_values(array_filter($candidates, fn (int $value): bool => $value > $answer));

        $rank = $random->getInt(max(0, $distractorCount - count($above)), min($distractorCount, count($below)));
        $values = [...array_slice($below, 0, $rank), $answer, ...array_slice($above, 0, $distractorCount - $rank)];
        sort($values);

        return [array_combine(Question::OPTION_KEYS, $values), Question::OPTION_KEYS[array_search($answer, $values, true)]];
    }
}

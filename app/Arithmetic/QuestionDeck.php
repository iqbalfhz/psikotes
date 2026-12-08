<?php

namespace App\Arithmetic;

use Closure;
use Random\Randomizer;

/**
 * Deals question kinds from a shuffled deck, so every kind appears before any repeats, and never repeats a question.
 */
final class QuestionDeck
{
    /**
     * @template TQuestion of array{body: string}
     *
     * @param  list<string>  $kinds
     * @param  Closure(string): TQuestion  $makeQuestion  Builds one question of the given kind.
     * @return list<TQuestion>
     */
    public static function deal(Randomizer $random, array $kinds, int $count, Closure $makeQuestion): array
    {
        $questions = [];
        $deck = [];

        while (count($questions) < $count) {
            if ($deck === []) {
                $deck = $random->shuffleArray($kinds);
            }
            $kind = array_pop($deck);

            do {
                $question = $makeQuestion($kind);
            } while (isset($questions[$question['body']]));

            $questions[$question['body']] = $question;
        }

        return array_values($questions);
    }
}

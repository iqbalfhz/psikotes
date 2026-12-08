<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Grades a timed multiple-choice session (text or figure options) without saving anything.
 */
final class ChoiceResults
{
    /**
     * Seconds allowed after the time limit for the automatic submit to arrive.
     */
    public const SUBMIT_GRACE_SECONDS = 15;

    public const SECONDS_PER_MINUTE = 60;

    /**
     * @param  array<int, array{answer: string}>  $questions  Keyed by position on the take page.
     * @param  array<int, string>  $answers  Chosen keys by position.
     * @return array{results: Collection<int, array<string, mixed>>, correctCount: int, wrongCount: int, unansweredCount: int, elapsedSeconds: int, isOvertime: bool}
     */
    public static function summarize(array $questions, array $answers, int $startedAt, int $minutes): array
    {
        $results = collect($questions)
            ->map(fn (array $question, int $index): array => $question + ['chosen' => $answers[$index] ?? null])
            ->values();
        $correctCount = $results->filter(fn (array $result): bool => $result['chosen'] === $result['answer'])->count();
        $unansweredCount = $results->whereNull('chosen')->count();
        $elapsedSeconds = max(0, now()->getTimestamp() - $startedAt);

        return [
            'results' => $results,
            'correctCount' => $correctCount,
            'wrongCount' => $results->count() - $correctCount - $unansweredCount,
            'unansweredCount' => $unansweredCount,
            'elapsedSeconds' => $elapsedSeconds,
            'isOvertime' => $elapsedSeconds > $minutes * self::SECONDS_PER_MINUTE + self::SUBMIT_GRACE_SECONDS,
        ];
    }

    public static function duration(int $seconds): string
    {
        return intdiv($seconds, self::SECONDS_PER_MINUTE).' menit '.($seconds % self::SECONDS_PER_MINUTE).' detik';
    }
}

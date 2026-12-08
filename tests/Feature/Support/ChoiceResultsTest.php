<?php

use App\Support\ChoiceResults;

it('pairs each question with the chosen key and counts the score', function () {
    // Position 1 is missing, as when a bank question was deleted during the session.
    $questions = [0 => ['answer' => 'A'], 2 => ['answer' => 'B'], 3 => ['answer' => 'C'], 4 => ['answer' => 'D']];

    $summary = ChoiceResults::summarize($questions, [0 => 'A', 1 => 'B', 2 => 'C', 4 => 'D'], now()->getTimestamp(), 10);

    expect($summary['results']->pluck('chosen')->all())->toBe(['A', 'C', null, 'D'])
        ->and($summary['correctCount'])->toBe(2)
        ->and($summary['wrongCount'])->toBe(1)
        ->and($summary['unansweredCount'])->toBe(1);
});

it('counts a submission as overtime only after the grace period', function (int $secondsTaken, bool $isOvertime) {
    $this->freezeTime();
    $summary = ChoiceResults::summarize([], [], now()->getTimestamp() - $secondsTaken, 10);

    expect($summary['elapsedSeconds'])->toBe($secondsTaken)
        ->and($summary['isOvertime'])->toBe($isOvertime);
})->with([
    'within the grace period' => [10 * 60 + ChoiceResults::SUBMIT_GRACE_SECONDS, false],
    'after the grace period' => [10 * 60 + ChoiceResults::SUBMIT_GRACE_SECONDS + 1, true],
]);

it('writes a duration in minutes and seconds', function () {
    expect(ChoiceResults::duration(125))->toBe('2 menit 5 detik')
        ->and(ChoiceResults::duration(0))->toBe('0 menit 0 detik');
});

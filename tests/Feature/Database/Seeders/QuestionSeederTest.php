<?php

use App\Models\Question;
use Database\Seeders\QuestionSeeder;

it('seeds enough active questions for every available multiple-choice test', function () {
    $availableTests = collect(config('psikotes.tests'))
        ->where('format', 'pilihan-ganda')
        ->where('status', 'tersedia');

    $this->seed(QuestionSeeder::class);

    expect($availableTests)->not->toBeEmpty();
    foreach ($availableTests as $test) {
        expect(Question::active()->forTest($test['slug'])->count())
            ->toBeGreaterThanOrEqual($test['question_count'], $test['slug']);
    }
});

it('gives every seeded question five distinct options, a valid key and an explanation', function () {
    $this->seed(QuestionSeeder::class);

    $invalid = Question::all()
        ->reject(fn (Question $question): bool => array_keys($question->options) === Question::OPTION_KEYS
            && count(array_unique($question->options)) === 5
            && array_key_exists($question->answer, $question->options)
            && filled($question->explanation))
        ->pluck('body');

    expect($invalid)->toBeEmpty();
});

it('can run again without duplicating questions', function () {
    $this->seed(QuestionSeeder::class);
    $firstRunCount = Question::count();

    $this->seed(QuestionSeeder::class);

    expect(Question::count())->toBe($firstRunCount);
});

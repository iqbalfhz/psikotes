<?php

use App\Models\Question;
use Database\Seeders\QuestionSeeder;

it('seeds enough active questions for the longest session of every available question bank test', function () {
    $bankTests = collect(config('psikotes.tests'))
        ->where('format', 'pilihan-ganda')
        ->where('status', 'tersedia')
        ->whereNull('generator');

    $this->seed(QuestionSeeder::class);

    expect($bankTests)->not->toBeEmpty();
    foreach ($bankTests as $test) {
        expect(Question::active()->forTest($test['slug'])->count())
            ->toBeGreaterThanOrEqual(max(array_keys($test['lengths'])), $test['slug']);
    }
});

it('seeds no rows for tests whose questions are generated', function () {
    $this->seed(QuestionSeeder::class);

    expect(Question::whereIn('test', collect(config('psikotes.tests'))->whereNotNull('generator')->pluck('slug'))->count())->toBe(0);
});

it('never seeds the same question twice', function () {
    $this->seed(QuestionSeeder::class);

    expect(Question::pluck('body')->duplicates())->toBeEmpty();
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

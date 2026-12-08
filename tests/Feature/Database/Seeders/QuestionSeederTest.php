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

it('seeds at least sixty questions of every verbal reasoning type', function () {
    $this->seed(QuestionSeeder::class);
    $bodies = Question::forTest('penalaran-verbal')->pluck('body');

    $types = [
        'sinonim' => fn (string $body): bool => str_starts_with($body, 'Sinonim kata '),
        'antonim' => fn (string $body): bool => str_starts_with($body, 'Antonim kata '),
        'analogi' => fn (string $body): bool => preg_match('/^[^:=]+ : [^:=]+ = [^:=]+ : …$/u', $body) === 1,
        'tidak sekelompok' => fn (string $body): bool => str_starts_with($body, 'Kata yang tidak sekelompok dengan '),
        'kesimpulan' => fn (string $body): bool => str_ends_with($body, 'Kesimpulan yang tepat adalah …'),
    ];

    foreach ($types as $type => $isOfType) {
        expect($bodies->filter($isOfType)->count())->toBeGreaterThanOrEqual(60, $type);
    }
});

it('spreads the keys of every bank test evenly over A to E', function () {
    $this->seed(QuestionSeeder::class);

    foreach (Question::all()->groupBy('test') as $test => $questions) {
        foreach (Question::OPTION_KEYS as $key) {
            expect($questions->where('answer', $key)->count() / $questions->count())
                ->toBeGreaterThanOrEqual(0.15, "{$test} {$key}")
                ->toBeLessThanOrEqual(0.25, "{$test} {$key}");
        }
    }
});

it('leaves questions changed in the admin panel as they are when run again', function () {
    $this->seed(QuestionSeeder::class);
    $question = Question::forTest('penalaran-verbal')->first();
    $question->update(['explanation' => 'Pembahasan yang diubah admin.', 'is_active' => false]);

    $this->seed(QuestionSeeder::class);

    expect($question->fresh())
        ->explanation->toBe('Pembahasan yang diubah admin.')
        ->is_active->toBeFalse();
});

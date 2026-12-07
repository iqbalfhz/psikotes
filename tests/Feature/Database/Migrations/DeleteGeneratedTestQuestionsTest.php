<?php

use App\Models\Question;

it('deletes the bank questions of tests whose questions are now generated', function () {
    Question::factory()->forTest('deret-angka')->count(2)->create();
    Question::factory()->forTest('hitung-cepat')->inactive()->create();
    $verbal = Question::factory()->forTest('penalaran-verbal')->count(3)->create();

    $migration = require database_path('migrations/2026_12_07_131711_delete_generated_test_questions.php');
    $migration->up();

    expect(Question::pluck('id')->sort()->values()->all())->toBe($verbal->pluck('id')->sort()->values()->all());
});

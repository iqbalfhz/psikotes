<?php

use App\Filament\Resources\Questions\Pages\CreateQuestion;
use App\Filament\Resources\Questions\Pages\ListQuestions;
use App\Models\Question;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('lists questions for a user allowed to view them', function () {
    $questions = Question::factory()->count(3)->create();
    $this->actingAs(panelUserWith(['ViewAny:Question']));

    $component = Livewire::test(ListQuestions::class);

    $component->assertCanSeeTableRecords($questions);
});

it('forbids the question list without the ViewAny permission', function () {
    $response = $this->actingAs(panelUserWith())->get('/admin/questions');

    $response->assertForbidden();
});

it('creates a question from the admin form', function () {
    $this->actingAs(panelUserWith(['ViewAny:Question', 'Create:Question']));

    $component = Livewire::test(CreateQuestion::class)
        ->fillForm([
            'test' => 'penalaran-verbal',
            'body' => 'Sinonim kata TEKUN adalah …',
            'options' => ['A' => 'malas', 'B' => 'rajin', 'C' => 'cepat', 'D' => 'pintar', 'E' => 'ramah'],
            'answer' => 'B',
            'explanation' => 'Tekun berarti rajin dan sungguh-sungguh.',
            'is_active' => true,
        ])
        ->call('create');

    $component->assertHasNoFormErrors()->assertRedirect();
    $question = Question::sole();
    expect($question->test)->toBe('penalaran-verbal')
        ->and($question->options)->toBe(['A' => 'malas', 'B' => 'rajin', 'C' => 'cepat', 'D' => 'pintar', 'E' => 'ramah'])
        ->and($question->answer)->toBe('B')
        ->and($question->is_active)->toBeTrue();
});

it('forbids the create page without the Create permission', function () {
    $response = $this->actingAs(panelUserWith(['ViewAny:Question']))->get('/admin/questions/create');

    $response->assertForbidden();
});

it('requires the test, question, all five options, answer key and explanation', function () {
    $this->actingAs(panelUserWith(['ViewAny:Question', 'Create:Question']));

    $component = Livewire::test(CreateQuestion::class)
        ->fillForm(['test' => null, 'body' => null, 'options' => [], 'answer' => null, 'explanation' => null])
        ->call('create');

    $component->assertHasFormErrors([
        'test' => 'required',
        'body' => 'required',
        'options.A' => 'required',
        'options.B' => 'required',
        'options.C' => 'required',
        'options.D' => 'required',
        'options.E' => 'required',
        'answer' => 'required',
        'explanation' => 'required',
    ]);
    expect(Question::count())->toBe(0);
});

it('rejects a test that does not draw from the question bank', function (string $slug) {
    $this->actingAs(panelUserWith(['ViewAny:Question', 'Create:Question']));

    $component = Livewire::test(CreateQuestion::class)
        ->fillForm(['test' => $slug])
        ->call('create');

    $component->assertHasFormErrors(['test' => 'in']);
})->with([
    'unknown slug' => 'tes-palsu',
    'colour plate test' => 'buta-warna',
    'generated multiple-choice test' => 'deret-angka',
]);

it('keeps the test name on questions left over from a test that is now generated', function () {
    $question = Question::factory()->forTest('deret-angka')->create();
    $this->actingAs(panelUserWith(['ViewAny:Question']));

    $component = Livewire::test(ListQuestions::class);

    $component->assertTableColumnFormattedStateSet('test', 'Deret angka', $question);
});

it('previews a question with its options, key and explanation', function () {
    $question = Question::factory()->create([
        'body' => 'Sinonim kata TEKUN adalah …',
        'options' => ['A' => 'malas', 'B' => 'rajin', 'C' => 'cepat', 'D' => 'pintar', 'E' => 'ramah'],
        'answer' => 'B',
        'explanation' => 'Tekun berarti rajin dan sungguh-sungguh.',
    ]);
    $this->actingAs(panelUserWith(['ViewAny:Question', 'View:Question']));

    $component = Livewire::test(ListQuestions::class)
        ->mountAction(TestAction::make('preview')->table($question));

    $component->assertMountedActionModalSee(['Sinonim kata TEKUN adalah …', 'malas', 'cepat', 'pintar', 'ramah', 'B. rajin', 'Tekun berarti rajin dan sungguh-sungguh.'])
        ->assertMountedActionModalDontSee('Soal ini nonaktif');
});

it('notes in the preview that an inactive question does not appear in tests', function () {
    $question = Question::factory()->inactive()->create();
    $this->actingAs(panelUserWith(['ViewAny:Question', 'View:Question']));

    $component = Livewire::test(ListQuestions::class)
        ->mountAction(TestAction::make('preview')->table($question));

    $component->assertMountedActionModalSee('Soal ini nonaktif');
});

it('escapes question text in the preview', function () {
    $question = Question::factory()->create([
        'body' => "<script>alert('soal')</script> …",
        'explanation' => '<img src=x onerror=alert(1)>',
    ]);
    $this->actingAs(panelUserWith(['ViewAny:Question', 'View:Question']));

    $component = Livewire::test(ListQuestions::class)
        ->mountAction(TestAction::make('preview')->table($question));

    $component->assertMountedActionModalSeeHtml('&lt;script&gt;')
        ->assertMountedActionModalDontSeeHtml("<script>alert('soal')</script>")
        ->assertMountedActionModalDontSeeHtml('<img src=x onerror=alert(1)>');
});

it('hides the preview without the View permission', function () {
    $question = Question::factory()->create();
    $this->actingAs(panelUserWith(['ViewAny:Question']));

    $component = Livewire::test(ListQuestions::class);

    $component->assertActionHidden(TestAction::make('preview')->table($question));
});

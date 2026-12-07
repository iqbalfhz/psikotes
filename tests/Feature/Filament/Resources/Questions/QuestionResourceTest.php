<?php

use App\Filament\Resources\Questions\Pages\CreateQuestion;
use App\Filament\Resources\Questions\Pages\ListQuestions;
use App\Models\Question;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * A panel user whose role holds the given Shield permissions (shield:generate grants them to super_admin).
 *
 * @param  list<string>  $permissions
 */
function panelUserWith(array $permissions = []): User
{
    $role = Role::create(['name' => 'panel_user']);
    foreach ($permissions as $permission) {
        $role->givePermissionTo(Permission::create(['name' => $permission]));
    }

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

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

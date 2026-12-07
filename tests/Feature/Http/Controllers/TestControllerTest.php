<?php

use App\Models\Question;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\get;

/**
 * Open the take page like a visitor would and return the session token it embeds.
 */
function startedToken(string $slug = 'deret-angka'): string
{
    preg_match('/name="token" value="([^"]+)"/', get("/tes/{$slug}/kerjakan")->getContent(), $matches);

    return $matches[1];
}

function wrongOption(Question $question): string
{
    return collect(Question::OPTION_KEYS)->first(fn (string $key): bool => $key !== $question->answer);
}

it('shows the question count, duration and start link of an available test', function () {
    Question::factory()->create();

    $response = $this->get('/tes/deret-angka');

    $response->assertOk();
    $response->assertSeeInOrder(['Jumlah soal', '10', 'Waktu', '10', 'menit']);
    $response->assertSee('href="'.route('tests.take', 'deret-angka').'"', false);
});

it('returns 404 for a test that cannot be taken', function (string $uri) {
    config()->set('psikotes.tests.1.status', 'segera');

    $response = $this->get($uri);

    $response->assertNotFound();
})->with([
    'unknown test' => '/tes/tidak-ada',
    'coming soon test' => '/tes/penalaran-verbal',
    'taking a coming soon test' => '/tes/penalaran-verbal/kerjakan',
]);

it('returns 404 when grading a test that cannot be taken', function () {
    config()->set('psikotes.tests.1.status', 'segera');

    $response = $this->post('/tes/penalaran-verbal/hasil', ['token' => 'apa-saja']);

    $response->assertNotFound();
});

it('does not run a test of another format through the multiple-choice engine', function () {
    // Penalaran verbal has no dedicated route, so this request reaches the generic engine.
    config()->set('psikotes.tests.1.format', 'koran');
    Question::factory()->forTest('penalaran-verbal')->create();

    $response = $this->get('/tes/penalaran-verbal/kerjakan');

    $response->assertNotFound();
});

it('tells visitors when a test has no active questions yet', function () {
    Question::factory()->inactive()->create();

    $response = $this->get('/tes/deret-angka');

    $response->assertOk();
    $response->assertSee('Soal untuk tes ini belum tersedia.');
    $response->assertDontSee('Mulai mengerjakan');
});

it('sends visitors back to the introduction when there is nothing to take', function () {
    Question::factory()->inactive()->create();

    $response = $this->get('/tes/deret-angka/kerjakan');

    $response->assertRedirect('/tes/deret-angka');
});

it('serves the configured number of active questions from the requested test only', function () {
    Question::factory()->count(12)->create();
    Question::factory()->inactive()->create(['body' => 'NONAKTIF, 1, 2, …']);
    Question::factory()->forTest('penalaran-verbal')->create(['body' => 'TES-LAIN, 1, 2, …']);

    $response = $this->get('/tes/deret-angka/kerjakan');

    $response->assertOk();
    expect(substr_count($response->getContent(), '<fieldset>'))->toBe(10);
    $response->assertDontSee('NONAKTIF');
    $response->assertDontSee('TES-LAIN');
});

it('uses every active question when fewer exist than the configured count', function () {
    Question::factory()->count(3)->create();

    $response = $this->get('/tes/deret-angka/kerjakan');

    $response->assertOk();
    expect(substr_count($response->getContent(), '<fieldset>'))->toBe(3);
});

it('keeps explanations and the session data out of the take page', function () {
    Question::factory()->create(['explanation' => 'PEMBAHASAN-RAHASIA']);

    $response = $this->get('/tes/deret-angka/kerjakan');

    $response->assertOk();
    $response->assertDontSee('PEMBAHASAN-RAHASIA');
    $response->assertDontSee('started_at');
});

it('scores correct, wrong and unanswered questions and shows every explanation', function () {
    [$correct, $wrong, $skipped] = Question::factory()->count(3)->sequence(
        ['explanation' => 'Pembahasan soal benar.'],
        ['explanation' => 'Pembahasan soal salah.'],
        ['explanation' => 'Pembahasan soal kosong.'],
    )->create();
    $token = startedToken();

    $response = $this->post('/tes/deret-angka/hasil', [
        'token' => $token,
        'answers' => [
            $correct->id => $correct->answer,
            $wrong->id => wrongOption($wrong),
        ],
    ]);

    $response->assertOk();
    $response->assertSee('/ 3');
    $response->assertSeeInOrder(['Benar', '1', 'Salah', '1', 'Tidak dijawab', '1', 'Waktu pengerjaan']);
    $response->assertSee('Pembahasan soal benar.');
    $response->assertSee('Pembahasan soal salah.');
    $response->assertSee('Pembahasan soal kosong.');
});

it('grades without writing anything to the database', function () {
    $question = Question::factory()->create();
    $token = startedToken();
    $writes = [];
    DB::listen(function (QueryExecuted $query) use (&$writes): void {
        if (! str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
            $writes[] = $query->sql;
        }
    });

    $response = $this->post('/tes/deret-angka/hasil', [
        'token' => $token,
        'answers' => [$question->id => $question->answer],
    ]);

    $response->assertOk();
    expect($writes)->toBe([]);
});

it('sends a tampered token back to the introduction with a message', function () {
    Question::factory()->create();

    $response = $this->post('/tes/deret-angka/hasil', ['token' => 'bukan-token-asli']);

    $response->assertRedirect('/tes/deret-angka');
    $response->assertSessionHas('status', 'Sesi tes tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');
});

it('rejects a token that was issued for another test', function () {
    config()->set('psikotes.tests.1', [
        ...config('psikotes.tests.1'),
        'status' => 'tersedia',
        'question_count' => 10,
        'duration_minutes' => 10,
    ]);
    Question::factory()->forTest('penalaran-verbal')->create();
    Question::factory()->create();
    $verbalToken = startedToken('penalaran-verbal');

    $response = $this->post('/tes/deret-angka/hasil', ['token' => $verbalToken]);

    $response->assertRedirect('/tes/deret-angka');
    $response->assertSessionHas('status');
});

it('rejects an answer outside A to E', function () {
    $question = Question::factory()->create();
    $token = startedToken();

    $response = $this->post('/tes/deret-angka/hasil', [
        'token' => $token,
        'answers' => [$question->id => 'F'],
    ]);

    $response->assertSessionHasErrors("answers.{$question->id}");
});

it('reports the time taken and flags a submission after the time limit', function () {
    $this->freezeTime();
    Question::factory()->create();
    $token = startedToken();
    $this->travel(11)->minutes();

    $response = $this->post('/tes/deret-angka/hasil', ['token' => $token]);

    $response->assertOk();
    $response->assertSee('11 menit 0 detik');
    $response->assertSee('Jawaban dikirim setelah batas 10 menit lewat.');
});

it('does not flag a submission within the time limit', function () {
    $this->freezeTime();
    Question::factory()->create();
    $token = startedToken();
    $this->travel(9)->minutes();

    $response = $this->post('/tes/deret-angka/hasil', ['token' => $token]);

    $response->assertOk();
    $response->assertSee('9 menit 0 detik');
    $response->assertDontSee('setelah batas');
});

it('keeps Daftar tes marked in the navigation on a test page', function () {
    Question::factory()->create();

    $response = $this->get('/tes/deret-angka');

    $response->assertOk();
    expect($response->getContent())->toMatch('#href="[^"]*/tes"\s+aria-current="page"#');
});

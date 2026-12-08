<?php

use App\Models\Question;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * Open the take page like a visitor would and return the session token it embeds.
 */
function startedToken(string $slug = 'penalaran-verbal', int $count = 10): string
{
    return tokenIn(get("/tes/{$slug}/kerjakan?jumlah={$count}")->getContent());
}

/**
 * The answer key in page order, read from the result of an unanswered submission.
 *
 * @return list<string>
 */
function resultKeys(string $slug, string $token): array
{
    preg_match_all('#Kunci</dt>\s*<dd[^>]*>([A-E])\.#', post("/tes/{$slug}/hasil", ['token' => $token])->getContent(), $matches);

    return $matches[1];
}

function otherKey(string $key): string
{
    return $key === 'A' ? 'B' : 'A';
}

it('offers every length with its time limit on a generated test', function () {
    $response = $this->get('/tes/hitung-cepat');

    $response->assertOk();
    $response->assertSeeInOrder(['10', 'soal', '5 menit', '20', 'soal', '10 menit', '30', 'soal', '15 menit']);
    foreach ([10, 20, 30] as $count) {
        $response->assertSee('href="'.route('tests.take', ['slug' => 'hitung-cepat', 'jumlah' => $count]).'"', false);
    }
});

it('offers only the lengths a bank test has enough active questions for', function () {
    Question::factory()->count(20)->create();
    Question::factory()->inactive()->create();

    $response = $this->get('/tes/penalaran-verbal');

    $response->assertOk();
    $response->assertSee('href="'.route('tests.take', ['slug' => 'penalaran-verbal', 'jumlah' => 20]).'"', false);
    $response->assertDontSee('href="'.route('tests.take', ['slug' => 'penalaran-verbal', 'jumlah' => 30]).'"', false);
});

it('tells visitors when a bank test has too few active questions', function () {
    Question::factory()->count(9)->create();

    $response = $this->get('/tes/penalaran-verbal');

    $response->assertOk();
    $response->assertSee('Soal untuk tes ini belum tersedia.');
    $response->assertDontSee('Mulai 10 soal');
});

it('returns 404 for a test that cannot be taken', function (string $uri) {
    config()->set(testConfigKey('penalaran-verbal').'.status', 'segera');

    $response = $this->get($uri);

    $response->assertNotFound();
})->with([
    'unknown test' => '/tes/tidak-ada',
    'coming soon test' => '/tes/penalaran-verbal',
    'taking a coming soon test' => '/tes/penalaran-verbal/kerjakan?jumlah=10',
]);

it('returns 404 when grading a test that cannot be taken', function () {
    config()->set(testConfigKey('penalaran-verbal').'.status', 'segera');

    $response = $this->post('/tes/penalaran-verbal/hasil', ['token' => 'apa-saja']);

    $response->assertNotFound();
});

it('does not run a test of another format through the multiple-choice engine', function () {
    // Penalaran verbal has no dedicated route, so this request reaches the generic engine.
    config()->set(testConfigKey('penalaran-verbal').'.format', 'koran');
    Question::factory()->count(10)->create();

    $response = $this->get('/tes/penalaran-verbal/kerjakan?jumlah=10');

    $response->assertNotFound();
});

it('returns 404 for a length that is not offered', function (string $uri) {
    Question::factory()->count(10)->create();

    $response = $this->get($uri);

    $response->assertNotFound();
})->with([
    'unknown length' => '/tes/deret-angka/kerjakan?jumlah=15',
    'no length' => '/tes/deret-angka/kerjakan',
    'more than the bank holds' => '/tes/penalaran-verbal/kerjakan?jumlah=20',
]);

it('serves the chosen number of generated questions with a matching timer', function (string $slug, int $count, int $minutes) {
    $response = $this->get("/tes/{$slug}/kerjakan?jumlah={$count}");

    $response->assertOk();
    $response->assertSee('data-timer="'.($minutes * 60).'"', false);
    expect(substr_count($response->getContent(), '<fieldset>'))->toBe($count)
        ->and(substr_count($response->getContent(), 'type="radio"'))->toBe($count * 5);
})->with([
    'number series, 10' => ['deret-angka', 10, 10],
    'number series, 30' => ['deret-angka', 30, 30],
    'quick arithmetic, 20' => ['hitung-cepat', 20, 10],
    'data comparison, 30' => ['ketelitian', 30, 12],
]);

it('gives every option its own row only in tests whose options are data to compare', function (string $slug, int $stackedQuestions) {
    $response = $this->get("/tes/{$slug}/kerjakan?jumlah=10");

    $response->assertOk();
    expect(substr_count($response->getContent(), 'flex gap-2 flex-col'))->toBe($stackedQuestions);
})->with([
    'data comparison' => ['ketelitian', 10],
    'number series' => ['deret-angka', 0],
]);

it('serves the chosen number of active questions from the requested bank test only', function () {
    Question::factory()->count(12)->create();
    Question::factory()->inactive()->create(['body' => 'NONAKTIF']);
    Question::factory()->forTest('deret-angka')->create(['body' => 'TES-LAIN']);

    $response = $this->get('/tes/penalaran-verbal/kerjakan?jumlah=10');

    $response->assertOk();
    $response->assertSee('data-timer="480"', false);
    expect(substr_count($response->getContent(), '<fieldset>'))->toBe(10);
    $response->assertDontSee('NONAKTIF');
    $response->assertDontSee('TES-LAIN');
});

it('keeps keys, explanations and the session data out of the take page', function (string $slug) {
    Question::factory()->count(10)->create(['explanation' => 'PEMBAHASAN-RAHASIA']);

    $response = $this->get("/tes/{$slug}/kerjakan?jumlah=10");

    $response->assertOk();
    $response->assertDontSee('PEMBAHASAN-RAHASIA');
    $response->assertDontSee('Kunci');
    $response->assertDontSee('Setiap suku');
    $response->assertDontSee('started_at');
})->with(['bank' => 'penalaran-verbal', 'generated' => 'deret-angka']);

it('scores correct, wrong and unanswered questions and explains each one', function (string $slug) {
    Question::factory()->count(10)->sequence(fn ($sequence): array => ['explanation' => 'Pembahasan nomor '.($sequence->index + 1).'.'])->create();
    $token = startedToken($slug);
    $keys = resultKeys($slug, $token);

    $response = $this->post("/tes/{$slug}/hasil", [
        'token' => $token,
        'answers' => [0 => $keys[0], 1 => otherKey($keys[1])],
    ]);

    $response->assertOk();
    $response->assertSeeInOrder(['Pembahasan', 'Benar</span>', 'Salah</span>', 'Tidak dijawab</span>'], false);
    expect($keys)->toHaveCount(10)
        ->and($response->getContent())
        ->toMatch('#text-7xl[^>]*>1</span>#')
        ->toMatch('#Benar</dt>\s*<dd[^>]*>1</dd>#')
        ->toMatch('#Salah</dt>\s*<dd[^>]*>1</dd>#')
        ->toMatch('#Tidak dijawab</dt>\s*<dd[^>]*>8</dd>#')
        ->and(substr_count($response->getContent(), 'leading-relaxed text-gray-700'))->toBe(10);
})->with(['bank' => 'penalaran-verbal', 'number series' => 'deret-angka', 'quick arithmetic' => 'hitung-cepat', 'data comparison' => 'ketelitian']);

it('keeps each answer on its own question when a bank question is deleted during the session', function () {
    $questions = Question::factory()->count(10)->sequence(fn ($sequence): array => ['body' => 'SOAL-'.$sequence->index])->create();
    $html = get('/tes/penalaran-verbal/kerjakan?jumlah=10')->getContent();
    preg_match_all('/SOAL-\d+/', $html, $bodies);
    $first = $questions->firstWhere('body', $bodies[0][0]);
    $second = $questions->firstWhere('body', $bodies[0][1]);
    $first->delete();

    $response = $this->post('/tes/penalaran-verbal/hasil', [
        'token' => tokenIn($html),
        'answers' => [0 => $first->answer, 1 => $second->answer],
    ]);

    $response->assertOk();
    expect($response->getContent())
        ->toMatch('#/ 9</span>#')
        ->toMatch('#Benar</dt>\s*<dd[^>]*>1</dd>#')
        ->toMatch('#Tidak dijawab</dt>\s*<dd[^>]*>8</dd>#');
});

it('grades without writing anything to the database', function () {
    Question::factory()->count(10)->create();
    $token = startedToken();
    $writes = [];
    DB::listen(function (QueryExecuted $query) use (&$writes): void {
        if (! str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
            $writes[] = $query->sql;
        }
    });

    $response = $this->post('/tes/penalaran-verbal/hasil', ['token' => $token, 'answers' => ['A', 'B']]);

    $response->assertOk();
    expect($writes)->toBe([]);
});

it('sends a tampered token back to the introduction with a message', function () {
    $response = $this->post('/tes/deret-angka/hasil', ['token' => 'bukan-token-asli']);

    $response->assertRedirect('/tes/deret-angka');
    $response->assertSessionHas('status', 'Sesi tes tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');
});

it('rejects a token that was issued for another test', function () {
    $response = $this->post('/tes/hitung-cepat/hasil', ['token' => startedToken('deret-angka')]);

    $response->assertRedirect('/tes/hitung-cepat');
    $response->assertSessionHas('status');
});

it('rejects a token with a length the test does not offer', function () {
    $token = Crypt::encryptString(json_encode(['test' => 'deret-angka', 'count' => 25, 'seed' => 1, 'started_at' => now()->getTimestamp()]));

    $response = $this->post('/tes/deret-angka/hasil', ['token' => $token]);

    $response->assertRedirect('/tes/deret-angka');
    $response->assertSessionHas('status');
});

it('rejects an answer outside A to E', function () {
    $response = $this->post('/tes/deret-angka/hasil', [
        'token' => startedToken('deret-angka'),
        'answers' => ['F'],
    ]);

    $response->assertSessionHasErrors('answers.0');
});

it('reports the time taken and flags a submission after the time limit of the chosen length', function () {
    $this->freezeTime();
    $token = startedToken('hitung-cepat', 20);
    $this->travel(11)->minutes();

    $response = $this->post('/tes/hitung-cepat/hasil', ['token' => $token]);

    $response->assertOk();
    $response->assertSee('20 soal, 10 menit');
    $response->assertSee('11 menit 0 detik');
    $response->assertSee('Jawaban dikirim setelah batas 10 menit lewat.');
    $response->assertSee('href="'.route('tests.take', ['slug' => 'hitung-cepat', 'jumlah' => 20]).'"', false);
});

it('does not flag a submission within the time limit', function () {
    $this->freezeTime();
    $token = startedToken('hitung-cepat', 20);
    $this->travel(9)->minutes();

    $response = $this->post('/tes/hitung-cepat/hasil', ['token' => $token]);

    $response->assertOk();
    $response->assertSee('9 menit 0 detik');
    $response->assertDontSee('setelah batas');
});

it('keeps Daftar tes marked in the navigation on a test page', function () {
    $response = $this->get('/tes/deret-angka');

    $response->assertOk();
    expect($response->getContent())->toMatch('#href="[^"]*/tes"\s+aria-current="page"#');
});

it('limits each visitor to 60 take and grade requests a minute', function () {
    foreach (range(1, 60) as $request) {
        get('/tes/deret-angka/kerjakan?jumlah=10')->assertOk();
    }

    post('/tes/deret-angka/hasil')->assertTooManyRequests();
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->get('/tes/deret-angka/kerjakan?jumlah=10')
        ->assertOk();
});

it('applies the visitor limit to every take and grade route', function () {
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route): bool => str_ends_with((string) $route->getName(), '.take') || str_ends_with((string) $route->getName(), '.grade'));

    expect($routes)->toHaveCount(8)
        ->each(fn ($route) => $route->gatherMiddleware()->toContain('throttle:tes'));
});

it('hands the browser history a summary that stays the same for a resent page', function () {
    $this->freezeTime();
    $token = startedToken('hitung-cepat', 20);
    $answers = [0 => resultKeys('hitung-cepat', $token)[0]];
    $this->travel(11)->minutes();

    $first = post('/tes/hitung-cepat/hasil', ['token' => $token, 'answers' => $answers]);
    $resent = post('/tes/hitung-cepat/hasil', ['token' => $token, 'answers' => $answers]);
    $other = post('/tes/hitung-cepat/hasil', ['token' => startedToken('hitung-cepat', 20)]);

    $first->assertSee('href="'.route('history').'"', false);
    expect(historyEntry($first))->toHaveKeys(['id', 'test', 'detail', 'score', 'extra'])
        ->toMatchArray([
            'test' => 'hitung-cepat',
            'detail' => '20 soal, 10 menit',
            'score' => '1 / 20 benar',
            'extra' => '11 menit 0 detik · lewat batas waktu',
        ])
        ->and(historyEntry($resent)['id'])->toBe(historyEntry($first)['id'])
        ->and(historyEntry($other)['id'])->not->toBe(historyEntry($first)['id']);
});

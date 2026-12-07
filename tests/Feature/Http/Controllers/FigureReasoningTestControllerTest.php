<?php

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * Open a session like a visitor would and return its token.
 */
function figureReasoningToken(string $mode = 'singkat'): string
{
    preg_match('/name="token" value="([^"]+)"/', get("/tes/penalaran-gambar/kerjakan?mode={$mode}")->getContent(), $matches);

    return $matches[1];
}

/**
 * The answer key as shown on the result page of an unanswered submission.
 *
 * @return list<string>
 */
function figureReasoningKeys(string $token): array
{
    preg_match_all('#Kunci</dt>\s*<dd[^>]*>\s*([A-E])#', post('/tes/penalaran-gambar/hasil', ['token' => $token])->getContent(), $matches);

    return $matches[1];
}

it('offers both lengths on the introduction page', function () {
    $response = $this->get('/tes/penalaran-gambar');

    $response->assertOk();
    $response->assertSeeInOrder(['Singkat', '10 soal, 10 menit', 'Lengkap', '15 soal, 12 menit']);
    $response->assertSee('href="'.route('figure-reasoning.take', ['mode' => 'singkat']).'"', false);
    $response->assertSee('href="'.route('figure-reasoning.take', ['mode' => 'lengkap']).'"', false);
});

it('shows as many questions with five drawn options as the chosen length has', function (string $mode, int $questions, int $minutes) {
    $response = $this->get("/tes/penalaran-gambar/kerjakan?mode={$mode}");

    $response->assertOk();
    $response->assertSee('data-timer="'.($minutes * 60).'"', false);
    expect(substr_count($response->getContent(), '<fieldset>'))->toBe($questions)
        ->and(substr_count($response->getContent(), 'type="radio"'))->toBe($questions * 5)
        ->and(substr_count($response->getContent(), 'viewBox="0 0 100 100"'))->toBeGreaterThan($questions * 5);
})->with([
    'short' => ['singkat', 10, 10],
    'full' => ['lengkap', 15, 12],
]);

it('does not reveal the key or the explanation before the answers are sent', function () {
    $response = $this->get('/tes/penalaran-gambar/kerjakan?mode=lengkap');

    $response->assertOk();
    $response->assertDontSee('Kunci');
    $response->assertDontSee('Pembahasan');
    $response->assertDontSee('berputar');
    $response->assertDontSee('Perubahan yang sama');
});

it('returns 404 for a length that does not exist', function (string $query) {
    $response = $this->get("/tes/penalaran-gambar/kerjakan{$query}");

    $response->assertNotFound();
})->with(['unknown length' => '?mode=lama', 'no length' => '']);

it('returns 404 while the figure reasoning test is not available', function () {
    config()->set('psikotes.tests.2.status', 'segera');

    $response = $this->get('/tes/penalaran-gambar');

    $response->assertNotFound();
});

it('counts correct, wrong and unanswered questions and explains each one', function () {
    $token = figureReasoningToken();
    $keys = figureReasoningKeys($token);
    $wrongKey = $keys[1] === 'A' ? 'B' : 'A';

    $response = $this->post('/tes/penalaran-gambar/hasil', [
        'token' => $token,
        'answers' => [0 => $keys[0], 1 => $wrongKey],
    ]);

    $response->assertOk();
    $response->assertSeeInOrder(['Pembahasan', 'Benar</span>', 'Salah</span>', 'Tidak dijawab</span>'], false);
    expect($keys)->toHaveCount(10)
        ->and($response->getContent())
        ->toMatch('#text-7xl[^>]*>1</span>#')
        ->toMatch('#Benar</dt>\s*<dd[^>]*>1</dd>#')
        ->toMatch('#Salah</dt>\s*<dd[^>]*>1</dd>#')
        ->toMatch('#Tidak dijawab</dt>\s*<dd[^>]*>8</dd>#')
        ->and(substr_count($response->getContent(), 'Perubahan yang sama diterapkan ke gambar ketiga.'))->toBe(5);
});

it('marks a submission that arrives after the time limit', function () {
    $token = figureReasoningToken();
    $this->travel(11)->minutes();

    $response = $this->post('/tes/penalaran-gambar/hasil', ['token' => $token]);

    $response->assertOk();
    $response->assertSee('Jawaban dikirim setelah batas 10 menit lewat.');
});

it('grades without writing anything to the database', function () {
    $token = figureReasoningToken();
    $writes = [];
    DB::listen(function (QueryExecuted $query) use (&$writes): void {
        if (! str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
            $writes[] = $query->sql;
        }
    });

    $response = $this->post('/tes/penalaran-gambar/hasil', ['token' => $token, 'answers' => ['A', 'B']]);

    $response->assertOk();
    expect($writes)->toBe([]);
});

it('sends a tampered token back to the introduction with a message', function () {
    $response = $this->post('/tes/penalaran-gambar/hasil', ['token' => 'bukan-token-asli']);

    $response->assertRedirect('/tes/penalaran-gambar');
    $response->assertSessionHas('status', 'Sesi tes tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');
});

it('rejects a complete session token that belongs to another test', function () {
    $token = Crypt::encryptString(json_encode(['test' => 'tes-koran', 'mode' => 'singkat', 'seed' => 1, 'started_at' => now()->getTimestamp()]));

    $response = $this->post('/tes/penalaran-gambar/hasil', ['token' => $token]);

    $response->assertRedirect('/tes/penalaran-gambar');
    $response->assertSessionHas('status');
});

it('rejects an answer outside A to E', function () {
    $response = $this->post('/tes/penalaran-gambar/hasil', ['token' => figureReasoningToken(), 'answers' => ['F']]);

    $response->assertSessionHasErrors('answers.0');
});

it('keeps Daftar tes marked in the navigation on the figure reasoning pages', function () {
    $response = $this->get('/tes/penalaran-gambar');

    $response->assertOk();
    expect($response->getContent())->toMatch('#href="[^"]*/tes"\s+aria-current="page"#');
});

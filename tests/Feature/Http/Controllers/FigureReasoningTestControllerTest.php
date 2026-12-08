<?php

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * Open a session like a visitor would and return its token.
 */
function figureReasoningToken(int $count = 10): string
{
    preg_match('/name="token" value="([^"]+)"/', get("/tes/penalaran-gambar/kerjakan?jumlah={$count}")->getContent(), $matches);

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

it('offers every length on the introduction page', function () {
    $response = $this->get('/tes/penalaran-gambar');

    $response->assertOk();
    $response->assertSeeInOrder(['10', 'soal', '10 menit', '20', 'soal', '20 menit', '30', 'soal', '30 menit']);
    foreach ([10, 20, 30] as $count) {
        $response->assertSee('href="'.route('figure-reasoning.take', ['jumlah' => $count]).'"', false);
    }
});

it('shows as many questions with five drawn options as the chosen length has', function (int $questions, int $minutes) {
    $response = $this->get("/tes/penalaran-gambar/kerjakan?jumlah={$questions}");

    $response->assertOk();
    $response->assertSee('data-timer="'.($minutes * 60).'"', false);
    expect(substr_count($response->getContent(), '<fieldset>'))->toBe($questions)
        ->and(substr_count($response->getContent(), 'type="radio"'))->toBe($questions * 5)
        ->and(substr_count($response->getContent(), 'viewBox="0 0 100 100"'))->toBeGreaterThan($questions * 5);
})->with([
    'ten' => [10, 10],
    'thirty' => [30, 30],
]);

it('does not reveal the key or the explanation before the answers are sent', function () {
    $response = $this->get('/tes/penalaran-gambar/kerjakan?jumlah=30');

    $response->assertOk();
    $response->assertDontSee('Kunci');
    $response->assertDontSee('Pembahasan');
    $response->assertDontSee('berputar');
    $response->assertDontSee('Perubahan yang sama');
});

it('returns 404 for a length that does not exist', function (string $query) {
    $response = $this->get("/tes/penalaran-gambar/kerjakan{$query}");

    $response->assertNotFound();
})->with(['unknown length' => '?jumlah=15', 'no length' => '']);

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
        ->and(substr_count($response->getContent(), 'Perubahan yang sama diterapkan ke gambar ketiga.'))->toBe(3);
});

it('asks for the odd figure out without a blank to fill', function () {
    $response = $this->get('/tes/penalaran-gambar/kerjakan?jumlah=10');

    $response->assertOk();
    expect(substr_count($response->getContent(), 'Gambar mana yang berbeda dari yang lain? Gambar yang hanya diputar dianggap sama.'))->toBe(3)
        ->and(substr_count($response->getContent(), '>?</span>'))->toBe(7);
});

it('shows the five figures again when discussing an odd-one-out question', function () {
    $response = $this->post('/tes/penalaran-gambar/hasil', ['token' => figureReasoningToken()]);

    $response->assertOk();
    // Four series with four figures, three analogies with three, three odd-one-out with five, and the key of all ten.
    expect(substr_count($response->getContent(), 'Gambar yang berbeda</p>'))->toBe(3)
        ->and(substr_count($response->getContent(), 'viewBox="0 0 100 100"'))->toBe(4 * 4 + 3 * 3 + 3 * 5 + 10);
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
    $token = Crypt::encryptString(json_encode(['test' => 'tes-koran', 'count' => 10, 'seed' => 1, 'started_at' => now()->getTimestamp()]));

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

it('hands the browser history a summary that stays the same for a resent page', function () {
    $this->freezeTime();
    $token = figureReasoningToken();
    $keys = figureReasoningKeys($token);

    $first = post('/tes/penalaran-gambar/hasil', ['token' => $token, 'answers' => [0 => $keys[0]]]);
    $other = post('/tes/penalaran-gambar/hasil', ['token' => figureReasoningToken()]);

    $first->assertSee('href="'.route('history').'"', false);
    expect(historyEntry($first))->toMatchArray([
        'test' => 'penalaran-gambar',
        'detail' => '10 soal, 10 menit',
        'score' => '1 / 10 benar',
        'extra' => '0 menit 0 detik',
    ])
        ->and(historyEntry(post('/tes/penalaran-gambar/hasil', ['token' => $token]))['id'])->toBe(historyEntry($first)['id'])
        ->and(historyEntry($other)['id'])->not->toBe(historyEntry($first)['id']);
});

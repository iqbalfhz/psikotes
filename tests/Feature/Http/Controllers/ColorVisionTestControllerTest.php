<?php

use App\Models\Question;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\get;

beforeEach(function () {
    // Every test plate shows 56 and the demonstration plate 12, so the expected answers are known.
    config()->set('psikotes.tests.5.numbers', ['56']);
});

/**
 * Open the colour plate test like a visitor would and return the session token it embeds.
 */
function colourPlateToken(string $mode = 'singkat'): string
{
    preg_match('/name="token" value="([^"]+)"/', get('/tes/buta-warna/kerjakan?mode='.$mode)->getContent(), $matches);

    return $matches[1];
}

/**
 * Answers for the demonstration plate and the test plates, keyed by plate index.
 *
 * @return array<int, string>
 */
function plateAnswers(string $demo, int $readPlates, int $testPlates = 10): array
{
    return [$demo, ...array_fill(0, $readPlates, '56'), ...array_fill(0, $testPlates - $readPlates, '')];
}

it('offers a short and a full test after the screen preparation', function () {
    $response = $this->get('/tes/buta-warna');

    $response->assertOk();
    $response->assertSeeInOrder(['Pelat uji', '10 atau 20', 'Siapkan layar dulu', 'Mulai singkat', 'Mulai lengkap']);
    $response->assertSee('href="'.route('color-vision.take', ['mode' => 'singkat']).'"', false);
    $response->assertSee('href="'.route('color-vision.take', ['mode' => 'lengkap']).'"', false);
});

it('returns 404 while the colour plate test is not available', function (string $uri) {
    config()->set('psikotes.tests.5.status', 'segera');

    $response = $this->get($uri);

    $response->assertNotFound();
})->with(['/tes/buta-warna', '/tes/buta-warna/kerjakan?mode=singkat']);

it('returns 404 for a test length that does not exist', function (string $uri) {
    $response = $this->get($uri);

    $response->assertNotFound();
})->with(['/tes/buta-warna/kerjakan', '/tes/buta-warna/kerjakan?mode=panjang']);

it('serves the demonstration plate first and then the test plates of the chosen length', function (string $mode, int $plates) {
    $response = $this->get('/tes/buta-warna/kerjakan?mode='.$mode);

    $response->assertOk();
    expect(substr_count($response->getContent(), 'role="img" aria-label="Pelat '))->toBe($plates);
    $response->assertSeeInOrder(['Pelat 1', 'Pelat contoh', 'Pelat 2']);
})->with([
    'singkat' => ['singkat', 11],
    'lengkap' => ['lengkap', 21],
]);

it('keeps the plate numbers out of the page', function () {
    $response = $this->get('/tes/buta-warna/kerjakan?mode=singkat');

    $response->assertOk();
    $response->assertDontSee('"number"', false);
    $response->assertDontSee('<text', false);
});

it('reaches the verdict that matches the answers for the chosen length', function (string $mode, array $answers, string $title, string $score) {
    $token = colourPlateToken($mode);

    $response = $this->post('/tes/buta-warna/hasil', ['token' => $token, 'answers' => $answers]);

    $response->assertOk();
    $response->assertSee($title);
    $response->assertSee($score);
})->with([
    'every plate read' => ['singkat', plateAnswers('12', 10), 'Tidak ada tanda kesulitan membedakan merah dan hijau', '/ 10'],
    'two plates missed' => ['singkat', plateAnswers('12', 8), 'Ada pelat yang terlewat', '/ 10'],
    'three plates missed' => ['singkat', plateAnswers('12', 7), 'Ada tanda kesulitan membedakan merah dan hijau', '/ 10'],
    'demonstration plate missed' => ['singkat', plateAnswers('', 10), 'Hasil tidak bisa dinilai', '/ 10'],
    'full: every plate read' => ['lengkap', plateAnswers('12', 20, 20), 'Tidak ada tanda kesulitan membedakan merah dan hijau', '/ 20'],
    'full: four plates missed' => ['lengkap', plateAnswers('12', 16, 20), 'Ada pelat yang terlewat', '/ 20'],
    'full: five plates missed' => ['lengkap', plateAnswers('12', 15, 20), 'Ada tanda kesulitan membedakan merah dan hijau', '/ 20'],
]);

it('names the chosen length on the result and repeats it from there', function () {
    $response = $this->post('/tes/buta-warna/hasil', ['token' => colourPlateToken('lengkap'), 'answers' => plateAnswers('12', 20, 20)]);

    $response->assertOk();
    $response->assertSee('Hasil latihan · Lengkap, 20 pelat uji');
    $response->assertSee('href="'.route('color-vision.take', ['mode' => 'lengkap']).'"', false);
    expect(historyEntry($response))->toMatchArray(['detail' => '20 pelat uji', 'score' => '20 / 20 pelat terbaca']);
});

it('sends a token without a known test length back to the introduction', function () {
    $token = Crypt::encryptString(json_encode(['test' => 'buta-warna', 'plates' => [['type' => 'demo', 'number' => '12', 'seed' => 1]]]));

    $response = $this->post('/tes/buta-warna/hasil', ['token' => $token]);

    $response->assertRedirect('/tes/buta-warna');
    $response->assertSessionHas('status');
});

it('counts an unseen plate as unread and lists it', function () {
    $token = colourPlateToken();

    $response = $this->post('/tes/buta-warna/hasil', ['token' => $token, 'answers' => plateAnswers('12', 9)]);

    $response->assertOk();
    $response->assertSeeInOrder(['9', '/ 10', 'pelat uji terbaca']);
    $response->assertSee('Tidak terlihat');
    expect(substr_count($response->getContent(), '>Tidak terbaca<'))->toBe(1);
});

it('does not repeat a number within a full session with the configured numbers', function () {
    config()->set('psikotes.tests.5.numbers', (require config_path('psikotes.php'))['tests'][5]['numbers']);
    $token = colourPlateToken('lengkap');

    $response = $this->post('/tes/buta-warna/hasil', ['token' => $token]);

    preg_match_all('#<dt[^>]*>Angka</dt>\s*<dd[^>]*>(\d+)</dd>#', $response->getContent(), $matches);
    $testPlateNumbers = array_slice($matches[1], 1);
    expect($testPlateNumbers)->toHaveCount(20)
        ->and(array_unique($testPlateNumbers))->toHaveCount(20);
});

it('accepts a number typed with a leading zero', function () {
    config()->set('psikotes.tests.5.numbers', ['5']);
    $token = colourPlateToken();

    $response = $this->post('/tes/buta-warna/hasil', ['token' => $token, 'answers' => ['12', ...array_fill(0, 10, '05')]]);

    $response->assertOk();
    $response->assertSee('Tidak ada tanda kesulitan membedakan merah dan hijau');
});

it('grades without writing anything to the database', function () {
    $token = colourPlateToken();
    $writes = [];
    DB::listen(function (QueryExecuted $query) use (&$writes): void {
        if (! str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
            $writes[] = $query->sql;
        }
    });

    $response = $this->post('/tes/buta-warna/hasil', ['token' => $token, 'answers' => plateAnswers('12', 10)]);

    $response->assertOk();
    expect($writes)->toBe([]);
});

it('sends a tampered token back to the introduction with a message', function () {
    $response = $this->post('/tes/buta-warna/hasil', ['token' => 'bukan-token-asli']);

    $response->assertRedirect('/tes/buta-warna');
    $response->assertSessionHas('status', 'Sesi tes tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');
});

it('rejects a token issued by the multiple-choice test', function () {
    Question::factory()->count(10)->create();
    preg_match('/name="token" value="([^"]+)"/', $this->get('/tes/penalaran-verbal/kerjakan?jumlah=10')->getContent(), $matches);

    $response = $this->post('/tes/buta-warna/hasil', ['token' => $matches[1]]);

    $response->assertRedirect('/tes/buta-warna');
    $response->assertSessionHas('status');
});

it('rejects an answer that is not a one or two digit number', function (string $answer) {
    $token = colourPlateToken();

    $response = $this->post('/tes/buta-warna/hasil', ['token' => $token, 'answers' => [1 => $answer]]);

    $response->assertSessionHasErrors('answers.1');
})->with(['letters' => 'ab', 'three digits' => '123']);

it('keeps Daftar tes marked in the navigation on the colour plate pages', function () {
    $response = $this->get('/tes/buta-warna');

    $response->assertOk();
    expect($response->getContent())->toMatch('#href="[^"]*/tes"\s+aria-current="page"#');
});

it('hands the browser history a summary that stays the same for a resent page', function () {
    $token = colourPlateToken();

    $first = $this->post('/tes/buta-warna/hasil', ['token' => $token, 'answers' => plateAnswers('12', 8)]);
    $resent = $this->post('/tes/buta-warna/hasil', ['token' => $token, 'answers' => plateAnswers('12', 8)]);
    $other = $this->post('/tes/buta-warna/hasil', ['token' => colourPlateToken(), 'answers' => plateAnswers('12', 10)]);

    $first->assertSee('href="'.route('history').'"', false);
    expect(historyEntry($first))->toMatchArray([
        'test' => 'buta-warna',
        'detail' => '10 pelat uji',
        'score' => '8 / 10 pelat terbaca',
        'extra' => 'Ada pelat yang terlewat',
    ])
        ->and(historyEntry($resent)['id'])->toBe(historyEntry($first)['id'])
        ->and(historyEntry($other)['id'])->not->toBe(historyEntry($first)['id']);
});

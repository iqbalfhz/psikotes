<?php

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\get;

/**
 * Open a sheet like a visitor would and return its token and the digits shown in each column.
 *
 * @return array{0: string, 1: list<list<int>>}
 */
function kraepelinSheet(string $mode = 'singkat'): array
{
    $html = get("/tes/tes-koran/kerjakan?mode={$mode}")->getContent();
    preg_match('/name="token" value="([^"]+)"/', $html, $token);
    preg_match_all('#<ol data-column.*?</ol>#s', $html, $columns);

    $digits = array_map(function (string $column): array {
        preg_match_all('#<li data-digit[^>]*>(\d)</li>#', $column, $matches);

        return array_map('intval', $matches[1]);
    }, $columns[0]);

    return [$token[1], $digits];
}

/**
 * The correct last digits for the first pairs of a column.
 *
 * @param  list<int>  $digits
 */
function kraepelinAnswers(array $digits, int $pairs): string
{
    return implode('', array_map(fn (int $index): int => ($digits[$index] + $digits[$index + 1]) % 10, range(0, $pairs - 1)));
}

it('offers both lengths on the introduction page', function () {
    $response = $this->get('/tes/tes-koran');

    $response->assertOk();
    $response->assertSeeInOrder(['Singkat', '10 lajur × 20 detik', 'Sedang', '20 lajur × 30 detik']);
    $response->assertSee('href="'.route('kraepelin.take', ['mode' => 'singkat']).'"', false);
    $response->assertSee('href="'.route('kraepelin.take', ['mode' => 'sedang']).'"', false);
});

it('hands out as many columns of fifty digits as the chosen length needs', function (string $mode, int $columns) {
    [$token, $digits] = kraepelinSheet($mode);

    expect($token)->not->toBeEmpty()
        ->and($digits)->toHaveCount($columns)
        ->and($digits)->each->toHaveCount(50);
})->with([
    'short' => ['singkat', 10],
    'medium' => ['sedang', 20],
]);

it('returns 404 for a length that does not exist', function (string $query) {
    $response = $this->get("/tes/tes-koran/kerjakan{$query}");

    $response->assertNotFound();
})->with(['unknown length' => '?mode=lama', 'no length' => '']);

it('returns 404 while the newspaper test is not available', function () {
    config()->set('psikotes.tests.4.status', 'segera');

    $response = $this->get('/tes/tes-koran');

    $response->assertNotFound();
});

it('scores the typed digits and summarises the four aspects', function () {
    [$token, $digits] = kraepelinSheet();
    $secondColumn = kraepelinAnswers($digits[1], 10);
    $wrongFirstDigit = (string) (((int) $secondColumn[0] + 1) % 10);

    $response = $this->post('/tes/tes-koran/hasil', [
        'token' => $token,
        'answers' => [
            kraepelinAnswers($digits[0], 10),
            $wrongFirstDigit.substr($secondColumn, 1),
        ],
    ]);

    // 20 pairs over 10 columns, one wrong, and every pair in the first half.
    $response->assertOk();
    $response->assertSeeInOrder(['Kecepatan', '2,0', 'Ketelitian', '95,0%', '1 salah', 'Keajegan', '10', 'Ketahanan', '−4,0']);
    $response->assertSee('Lajur 2: 10 dikerjakan, 9 benar, 1 salah');
});

it('grades without writing anything to the database', function () {
    [$token, $digits] = kraepelinSheet();
    $writes = [];
    DB::listen(function (QueryExecuted $query) use (&$writes): void {
        if (! str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
            $writes[] = $query->sql;
        }
    });

    $response = $this->post('/tes/tes-koran/hasil', ['token' => $token, 'answers' => [kraepelinAnswers($digits[0], 5)]]);

    $response->assertOk();
    expect($writes)->toBe([]);
});

it('sends a tampered token back to the introduction with a message', function () {
    $response = $this->post('/tes/tes-koran/hasil', ['token' => 'bukan-token-asli']);

    $response->assertRedirect('/tes/tes-koran');
    $response->assertSessionHas('status', 'Sesi tes tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');
});

it('rejects a token issued by the colour plate test', function () {
    preg_match('/name="token" value="([^"]+)"/', $this->get('/tes/buta-warna/kerjakan?mode=singkat')->getContent(), $matches);

    $response = $this->post('/tes/tes-koran/hasil', ['token' => $matches[1]]);

    $response->assertRedirect('/tes/tes-koran');
    $response->assertSessionHas('status');
});

it('rejects a column answer that is not a string of at most 49 digits', function (string $answer) {
    [$token] = kraepelinSheet();

    $response = $this->post('/tes/tes-koran/hasil', ['token' => $token, 'answers' => [$answer]]);

    $response->assertSessionHasErrors('answers.0');
})->with([
    'letters' => '12ab',
    'longer than the pairs in a column' => str_repeat('1', 50),
]);

it('keeps Daftar tes marked in the navigation on the newspaper test pages', function () {
    $response = $this->get('/tes/tes-koran');

    $response->assertOk();
    expect($response->getContent())->toMatch('#href="[^"]*/tes"\s+aria-current="page"#');
});

it('hands the browser history a summary that stays the same for a resent page', function () {
    [$token, $digits] = kraepelinSheet();
    $secondColumn = kraepelinAnswers($digits[1], 10);
    $wrongFirstDigit = (string) (((int) $secondColumn[0] + 1) % 10);
    $answers = [kraepelinAnswers($digits[0], 10), $wrongFirstDigit.substr($secondColumn, 1)];

    $first = $this->post('/tes/tes-koran/hasil', ['token' => $token, 'answers' => $answers]);
    $resent = $this->post('/tes/tes-koran/hasil', ['token' => $token, 'answers' => $answers]);
    $other = $this->post('/tes/tes-koran/hasil', ['token' => kraepelinSheet()[0]]);

    $first->assertSee('href="'.route('history').'"', false);
    expect(historyEntry($first))->toMatchArray([
        'test' => 'tes-koran',
        'detail' => '10 lajur × 20 detik',
        'score' => 'Kecepatan 2,0 · Ketelitian 95,0%',
        'extra' => 'Keajegan 10 · Ketahanan −4,0',
    ])
        ->and(historyEntry($resent)['id'])->toBe(historyEntry($first)['id'])
        ->and(historyEntry($other)['id'])->not->toBe(historyEntry($first)['id']);
});

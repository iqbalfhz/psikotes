<?php

use App\Support\SessionToken;
use Illuminate\Support\Facades\Crypt;

it('reads back the session it encrypted', function () {
    $session = ['test' => 'deret-angka', 'count' => 10, 'seed' => 42];

    expect(SessionToken::decrypt(SessionToken::encrypt($session)))->toBe($session);
});

it('gives no session for a tampered token or one that does not hold a session', function (string $token) {
    expect(SessionToken::decrypt($token))->toBeNull();
})->with([
    'tampered' => 'bukan-token',
    'plain text inside' => fn (): string => Crypt::encryptString('"teks"'),
]);

it('gives one attempt ID per token', function () {
    $first = SessionToken::encrypt(['seed' => 1]);
    $second = SessionToken::encrypt(['seed' => 1]);

    expect(SessionToken::attemptId($first))->toBe(SessionToken::attemptId($first))
        ->not->toBe(SessionToken::attemptId($second));
});

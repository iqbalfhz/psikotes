<?php

namespace App\Http\Controllers;

use App\Http\Requests\GradeKraepelinRequest;
use App\Kraepelin\Sheet;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;
use Random\Randomizer;

class KraepelinTestController extends Controller
{
    private const SLUG = 'tes-koran';

    /**
     * Show the introduction with a start button for each length.
     */
    public function show(): View
    {
        return view('pages.kraepelin.show', ['test' => $this->test()]);
    }

    /**
     * Hand out a fresh sheet for the chosen length; the digits are public, only the seed is kept in the token.
     */
    public function take(Request $request): View
    {
        $test = $this->test();
        $modeName = $request->query('mode');

        abort_unless(is_string($modeName) && isset($test['modes'][$modeName]), 404);

        $mode = $test['modes'][$modeName];
        $seed = (new Randomizer)->getInt(1, PHP_INT_MAX);

        return view('pages.kraepelin.take', [
            'test' => $test,
            'modeName' => $modeName,
            'mode' => $mode,
            'columns' => Sheet::columns($seed, $mode['columns'], $test['digits_per_column']),
            'token' => Crypt::encryptString(json_encode(['test' => self::SLUG, 'mode' => $modeName, 'seed' => $seed])),
        ]);
    }

    /**
     * Rebuild the sheet from the token, score the typed digits and render the result without saving anything.
     */
    public function grade(GradeKraepelinRequest $request): View|RedirectResponse
    {
        $test = $this->test();
        $session = $this->decodeToken($request->validated('token'), $test);

        if ($session === null) {
            return to_route('kraepelin.show')
                ->with('status', 'Sesi tes tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');
        }

        $mode = $test['modes'][$session['mode']];
        $columns = Sheet::columns($session['seed'], $mode['columns'], $test['digits_per_column']);

        return view('pages.kraepelin.result', [
            'attemptId' => hash('xxh128', $request->validated('token')),
            'test' => $test,
            'modeName' => $session['mode'],
            'mode' => $mode,
            'pairsPerColumn' => $test['digits_per_column'] - 1,
            'score' => Sheet::score($columns, $request->validated('answers', [])),
        ]);
    }

    /**
     * The newspaper test from config/psikotes.php, or 404 while it is not available.
     *
     * @return array{slug: string, name: string, category: string, description: string, format: string, status: string, digits_per_column: int, modes: array<string, array{columns: int, seconds: int}>}
     */
    private function test(): array
    {
        $test = collect(config('psikotes.tests'))->firstWhere('slug', self::SLUG);

        abort_unless($test !== null && $test['format'] === 'koran' && $test['status'] === 'tersedia', 404);

        return $test;
    }

    /**
     * @param  array{modes: array<string, array{columns: int, seconds: int}>}  $test
     * @return array{test: string, mode: string, seed: int}|null
     */
    private function decodeToken(string $token, array $test): ?array
    {
        try {
            $session = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            return null;
        }

        $isValid = is_array($session)
            && ($session['test'] ?? null) === self::SLUG
            && isset($test['modes'][$session['mode'] ?? '']);

        return $isValid ? $session : null;
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\GradeKraepelinRequest;
use App\Kraepelin\Sheet;
use App\Support\SessionToken;
use App\Support\TestCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KraepelinTestController extends Controller
{
    public const SLUG = 'tes-koran';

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
        $seed = SessionToken::newSeed();

        return view('pages.kraepelin.take', [
            'test' => $test,
            'modeName' => $modeName,
            'mode' => $mode,
            'columns' => Sheet::columns($seed, $mode['columns'], $test['digits_per_column']),
            'token' => SessionToken::encrypt(['test' => self::SLUG, 'mode' => $modeName, 'seed' => $seed]),
        ]);
    }

    /**
     * Rebuild the sheet from the token, score the typed digits and render the result without saving anything.
     */
    public function grade(GradeKraepelinRequest $request): View|RedirectResponse
    {
        $test = $this->test();
        $token = $request->validated('token');
        $session = $this->decodeToken($token, $test);

        if ($session === null) {
            return $this->invalidSession('kraepelin.show');
        }

        $mode = $test['modes'][$session['mode']];
        $columns = Sheet::columns($session['seed'], $mode['columns'], $test['digits_per_column']);

        return view('pages.kraepelin.result', [
            'attemptId' => SessionToken::attemptId($token),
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
        return TestCatalog::available(self::SLUG, TestCatalog::FORMAT_KRAEPELIN);
    }

    /**
     * @param  array{modes: array<string, array{columns: int, seconds: int}>}  $test
     * @return array{test: string, mode: string, seed: int}|null
     */
    private function decodeToken(string $token, array $test): ?array
    {
        $session = SessionToken::decrypt($token);

        $isValid = $session !== null
            && ($session['test'] ?? null) === self::SLUG
            && isset($test['modes'][$session['mode'] ?? '']);

        return $isValid ? $session : null;
    }
}

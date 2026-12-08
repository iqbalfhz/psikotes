<?php

namespace App\Http\Controllers;

use App\FigureReasoning\QuestionGenerator;
use App\Http\Requests\GradeFigureReasoningRequest;
use App\Support\ChoiceResults;
use App\Support\SessionToken;
use App\Support\TestCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FigureReasoningTestController extends Controller
{
    private const SLUG = 'penalaran-gambar';

    /**
     * Show the introduction with a start button for each length.
     */
    public function show(): View
    {
        return view('pages.figure-reasoning.show', ['test' => $this->test()]);
    }

    /**
     * Generate fresh questions for the chosen length; only the seed travels in the token.
     */
    public function take(Request $request): View
    {
        $test = $this->test();
        $count = $request->integer('jumlah');

        abort_unless(isset($test['lengths'][$count]), 404);

        $seed = SessionToken::newSeed();

        return view('pages.figure-reasoning.take', [
            'test' => $test,
            'minutes' => $test['lengths'][$count],
            'questions' => QuestionGenerator::questions($seed, $count),
            'token' => SessionToken::encrypt([
                'test' => self::SLUG,
                'count' => $count,
                'seed' => $seed,
                'started_at' => now()->getTimestamp(),
            ]),
        ]);
    }

    /**
     * Rebuild the questions from the token and grade the answers without saving anything.
     */
    public function grade(GradeFigureReasoningRequest $request): View|RedirectResponse
    {
        $test = $this->test();
        $token = $request->validated('token');
        $session = $this->decodeToken($token, $test);

        if ($session === null) {
            return $this->invalidSession('figure-reasoning.show');
        }

        $minutes = $test['lengths'][$session['count']];
        $questions = QuestionGenerator::questions($session['seed'], $session['count']);

        return view('pages.figure-reasoning.result', [
            'attemptId' => SessionToken::attemptId($token),
            'test' => $test,
            'count' => $session['count'],
            'minutes' => $minutes,
            ...ChoiceResults::summarize($questions, $request->validated('answers', []), $session['started_at'], $minutes),
        ]);
    }

    /**
     * The figure reasoning test from config/psikotes.php, or 404 while it is not available.
     *
     * @return array{slug: string, name: string, category: string, description: string, format: string, status: string, lengths: array<int, int>}
     */
    private function test(): array
    {
        return TestCatalog::available(self::SLUG, TestCatalog::FORMAT_FIGURES);
    }

    /**
     * @param  array{lengths: array<int, int>}  $test
     * @return array{test: string, count: int, seed: int, started_at: int}|null
     */
    private function decodeToken(string $token, array $test): ?array
    {
        $session = SessionToken::decrypt($token);

        $isValid = $session !== null
            && ($session['test'] ?? null) === self::SLUG
            && isset($test['lengths'][$session['count'] ?? 0], $session['seed'], $session['started_at']);

        return $isValid ? $session : null;
    }
}

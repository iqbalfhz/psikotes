<?php

namespace App\Http\Controllers;

use App\FigureReasoning\QuestionGenerator;
use App\Http\Requests\GradeFigureReasoningRequest;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;
use Random\Randomizer;

class FigureReasoningTestController extends Controller
{
    private const SLUG = 'penalaran-gambar';

    /**
     * Seconds allowed after the time limit for the automatic submit to arrive.
     */
    private const SUBMIT_GRACE_SECONDS = 15;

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

        $seed = (new Randomizer)->getInt(1, PHP_INT_MAX);

        return view('pages.figure-reasoning.take', [
            'test' => $test,
            'minutes' => $test['lengths'][$count],
            'questions' => QuestionGenerator::questions($seed, $count),
            'token' => Crypt::encryptString(json_encode([
                'test' => self::SLUG,
                'count' => $count,
                'seed' => $seed,
                'started_at' => now()->getTimestamp(),
            ])),
        ]);
    }

    /**
     * Rebuild the questions from the token and grade the answers without saving anything.
     */
    public function grade(GradeFigureReasoningRequest $request): View|RedirectResponse
    {
        $test = $this->test();
        $session = $this->decodeToken($request->validated('token'), $test);

        if ($session === null) {
            return to_route('figure-reasoning.show')
                ->with('status', 'Sesi tes tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');
        }

        $minutes = $test['lengths'][$session['count']];
        $answers = $request->validated('answers', []);
        $results = collect(QuestionGenerator::questions($session['seed'], $session['count']))
            ->map(fn (array $question, int $index): array => $question + ['chosen' => $answers[$index] ?? null]);
        $elapsedSeconds = max(0, now()->getTimestamp() - $session['started_at']);

        return view('pages.figure-reasoning.result', [
            'attemptId' => hash('xxh128', $request->validated('token')),
            'test' => $test,
            'count' => $session['count'],
            'minutes' => $minutes,
            'results' => $results,
            'correctCount' => $results->filter(fn (array $result): bool => $result['chosen'] === $result['answer'])->count(),
            'unansweredCount' => $results->whereNull('chosen')->count(),
            'elapsedSeconds' => $elapsedSeconds,
            'isOvertime' => $elapsedSeconds > $minutes * 60 + self::SUBMIT_GRACE_SECONDS,
        ]);
    }

    /**
     * The figure reasoning test from config/psikotes.php, or 404 while it is not available.
     *
     * @return array{slug: string, name: string, category: string, description: string, format: string, status: string, lengths: array<int, int>}
     */
    private function test(): array
    {
        $test = collect(config('psikotes.tests'))->firstWhere('slug', self::SLUG);

        abort_unless($test !== null && $test['format'] === 'gambar' && $test['status'] === 'tersedia', 404);

        return $test;
    }

    /**
     * @param  array{lengths: array<int, int>}  $test
     * @return array{test: string, count: int, seed: int, started_at: int}|null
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
            && isset($test['lengths'][$session['count'] ?? 0], $session['seed'], $session['started_at']);

        return $isValid ? $session : null;
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\GradeTestRequest;
use App\Models\Question;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class TestController extends Controller
{
    /**
     * Seconds allowed after the time limit for the automatic submit to arrive.
     */
    private const SUBMIT_GRACE_SECONDS = 15;

    /**
     * Show the introduction page of an available test.
     */
    public function show(string $slug): View
    {
        return view('pages.tests.show', [
            'test' => $this->availableTest($slug),
            'hasQuestions' => Question::active()->forTest($slug)->exists(),
        ]);
    }

    /**
     * Start a session with random active questions; answer keys stay on the server.
     */
    public function take(string $slug): View|RedirectResponse
    {
        $test = $this->availableTest($slug);

        $questions = Question::active()
            ->forTest($slug)
            ->inRandomOrder()
            ->limit($test['question_count'])
            ->get(['id', 'body', 'options']);

        if ($questions->isEmpty()) {
            return to_route('tests.show', $slug);
        }

        // Nothing is stored: the question set and start time travel in an encrypted token.
        $token = Crypt::encryptString(json_encode([
            'test' => $slug,
            'questions' => $questions->modelKeys(),
            'started_at' => now()->getTimestamp(),
        ]));

        return view('pages.tests.take', [
            'test' => $test,
            'questions' => $questions,
            'token' => $token,
        ]);
    }

    /**
     * Grade the submitted answers and render the result without saving anything.
     */
    public function grade(GradeTestRequest $request, string $slug): View|RedirectResponse
    {
        $test = $this->availableTest($slug);
        $attempt = $this->decodeToken($request->validated('token'), $slug);

        if ($attempt === null) {
            return to_route('tests.show', $slug)
                ->with('status', 'Sesi tes tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');
        }

        $answers = $request->validated('answers', []);
        $questionOrder = array_flip($attempt['questions']);

        $results = Question::forTest($slug)
            ->findMany($attempt['questions'])
            ->sortBy(fn (Question $question): int => $questionOrder[$question->id])
            ->map(fn (Question $question): array => [
                'question' => $question,
                'chosen' => $answers[$question->id] ?? null,
            ])
            ->values();

        $elapsedSeconds = max(0, now()->getTimestamp() - $attempt['started_at']);

        return view('pages.tests.result', [
            'test' => $test,
            'results' => $results,
            'correctCount' => $results->filter(fn (array $result): bool => $result['chosen'] === $result['question']->answer)->count(),
            'unansweredCount' => $results->whereNull('chosen')->count(),
            'elapsedSeconds' => $elapsedSeconds,
            'isOvertime' => $elapsedSeconds > $test['duration_minutes'] * 60 + self::SUBMIT_GRACE_SECONDS,
        ]);
    }

    /**
     * Find an available multiple-choice test from config/psikotes.php, or abort with 404.
     *
     * @return array{slug: string, name: string, category: string, description: string, format: string, status: string, question_count: int, duration_minutes: int}
     */
    private function availableTest(string $slug): array
    {
        $test = collect(config('psikotes.tests'))->firstWhere('slug', $slug);

        abort_unless($test !== null && $test['format'] === 'pilihan-ganda' && $test['status'] === 'tersedia', 404);

        return $test;
    }

    /**
     * Decrypt a session token; null when it is tampered with or belongs to another test.
     *
     * @return array{test: string, questions: list<int>, started_at: int}|null
     */
    private function decodeToken(string $token, string $slug): ?array
    {
        try {
            $attempt = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            return null;
        }

        return is_array($attempt) && ($attempt['test'] ?? null) === $slug ? $attempt : null;
    }
}

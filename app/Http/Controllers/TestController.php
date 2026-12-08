<?php

namespace App\Http\Controllers;

use App\Http\Requests\GradeTestRequest;
use App\Models\Question;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;
use Random\Randomizer;

class TestController extends Controller
{
    /**
     * Seconds allowed after the time limit for the automatic submit to arrive.
     */
    private const SUBMIT_GRACE_SECONDS = 15;

    /**
     * Show the introduction page with the lengths a visitor can choose.
     */
    public function show(string $slug): View
    {
        $test = $this->availableTest($slug);

        return view('pages.tests.show', [
            'test' => $test,
            'lengths' => self::offeredLengths($test),
        ]);
    }

    /**
     * Start a session of the chosen length, from the generator or the question bank; answer keys stay on the server.
     */
    public function take(Request $request, string $slug): View
    {
        $test = $this->availableTest($slug);
        $count = $request->integer('jumlah');

        abort_unless(isset(self::offeredLengths($test)[$count]), 404);

        // Nothing is stored: the seed or the question IDs travel in an encrypted token.
        $session = ['test' => $slug, 'count' => $count, 'started_at' => now()->getTimestamp()];

        if (isset($test['generator'])) {
            $session['seed'] = (new Randomizer)->getInt(1, PHP_INT_MAX);
            $questions = $test['generator']::questions($session['seed'], $count);
        } else {
            $bankQuestions = Question::active()->forTest($slug)->inRandomOrder()->limit($count)->get(['id', 'body', 'options']);
            $session['questions'] = $bankQuestions->modelKeys();
            $questions = $bankQuestions->map(fn (Question $question): array => $question->only(['body', 'options']))->all();
        }

        return view('pages.tests.take', [
            'test' => $test,
            'minutes' => $test['lengths'][$count],
            'questions' => $questions,
            'token' => Crypt::encryptString(json_encode($session)),
        ]);
    }

    /**
     * Rebuild the session's questions, grade the answers and render the result without saving anything.
     */
    public function grade(GradeTestRequest $request, string $slug): View|RedirectResponse
    {
        $test = $this->availableTest($slug);
        $session = $this->decodeToken($request->validated('token'), $test);

        if ($session === null) {
            return to_route('tests.show', $slug)
                ->with('status', 'Sesi tes tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');
        }

        $answers = $request->validated('answers', []);
        $questions = isset($test['generator'])
            ? $test['generator']::questions($session['seed'], $session['count'])
            : $this->bankQuestions($slug, $session['questions']);

        $results = collect($questions)
            ->map(fn (array $question, int $index): array => $question + ['chosen' => $answers[$index] ?? null])
            ->values();
        $minutes = $test['lengths'][$session['count']];
        $elapsedSeconds = max(0, now()->getTimestamp() - $session['started_at']);

        return view('pages.tests.result', [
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
     * Find an available multiple-choice test from config/psikotes.php, or abort with 404.
     *
     * @return array{slug: string, name: string, category: string, description: string, format: string, status: string, generator?: class-string, lengths: array<int, int>}
     */
    private function availableTest(string $slug): array
    {
        $test = collect(config('psikotes.tests'))->firstWhere('slug', $slug);

        abort_unless($test !== null && $test['format'] === 'pilihan-ganda' && $test['status'] === 'tersedia', 404);

        return $test;
    }

    /**
     * Question count => minutes; a bank test offers only the lengths it has enough active questions for.
     *
     * @param  array{slug: string, generator?: class-string, lengths: array<int, int>}  $test
     * @return array<int, int>
     */
    public static function offeredLengths(array $test): array
    {
        if (isset($test['generator'])) {
            return $test['lengths'];
        }

        $activeCount = Question::active()->forTest($test['slug'])->count();

        return array_filter($test['lengths'], fn (int $count): bool => $count <= $activeCount, ARRAY_FILTER_USE_KEY);
    }

    /**
     * The bank questions of a session keyed by their position on the take page; deleted ones drop out.
     *
     * @param  list<int>  $ids
     * @return array<int, array{body: string, options: array<string, string>, answer: string, explanation: string}>
     */
    private function bankQuestions(string $slug, array $ids): array
    {
        $questions = Question::forTest($slug)->findMany($ids)->keyBy('id');

        return collect($ids)
            ->filter(fn (int $id): bool => $questions->has($id))
            ->map(fn (int $id): array => $questions[$id]->only(['body', 'options', 'answer', 'explanation']))
            ->all();
    }

    /**
     * Decrypt a session token; null when it is tampered with, belongs to another test or has an unknown length.
     *
     * @param  array{slug: string, generator?: class-string, lengths: array<int, int>}  $test
     * @return array{test: string, count: int, started_at: int, seed?: int, questions?: list<int>}|null
     */
    private function decodeToken(string $token, array $test): ?array
    {
        try {
            $session = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            return null;
        }

        $isValid = is_array($session)
            && ($session['test'] ?? null) === $test['slug']
            && isset($test['lengths'][$session['count'] ?? 0], $session['started_at'])
            && (isset($test['generator']) ? is_int($session['seed'] ?? null) : is_array($session['questions'] ?? null));

        return $isValid ? $session : null;
    }
}

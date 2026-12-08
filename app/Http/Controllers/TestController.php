<?php

namespace App\Http\Controllers;

use App\Http\Requests\GradeTestRequest;
use App\Models\Question;
use App\Support\ChoiceResults;
use App\Support\SessionToken;
use App\Support\TestCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TestController extends Controller
{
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
            $session['seed'] = SessionToken::newSeed();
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
            'token' => SessionToken::encrypt($session),
        ]);
    }

    /**
     * Rebuild the session's questions, grade the answers and render the result without saving anything.
     */
    public function grade(GradeTestRequest $request, string $slug): View|RedirectResponse
    {
        $test = $this->availableTest($slug);
        $token = $request->validated('token');
        $session = $this->decodeToken($token, $test);

        if ($session === null) {
            return $this->invalidSession('tests.show', $slug);
        }

        $questions = isset($test['generator'])
            ? $test['generator']::questions($session['seed'], $session['count'])
            : $this->bankQuestions($slug, $session['questions']);
        $minutes = $test['lengths'][$session['count']];

        return view('pages.tests.result', [
            'attemptId' => SessionToken::attemptId($token),
            'test' => $test,
            'count' => $session['count'],
            'minutes' => $minutes,
            ...ChoiceResults::summarize($questions, $request->validated('answers', []), $session['started_at'], $minutes),
        ]);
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
     * @return array{slug: string, name: string, category: string, description: string, format: string, status: string, generator?: class-string, lengths: array<int, int>}
     */
    private function availableTest(string $slug): array
    {
        return TestCatalog::available($slug, TestCatalog::FORMAT_MULTIPLE_CHOICE);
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
     * The session in the token; null when it belongs to another test or has an unknown length.
     *
     * @param  array{slug: string, generator?: class-string, lengths: array<int, int>}  $test
     * @return array{test: string, count: int, started_at: int, seed?: int, questions?: list<int>}|null
     */
    private function decodeToken(string $token, array $test): ?array
    {
        $session = SessionToken::decrypt($token);

        $isValid = $session !== null
            && ($session['test'] ?? null) === $test['slug']
            && isset($test['lengths'][$session['count'] ?? 0], $session['started_at'])
            && (isset($test['generator']) ? is_int($session['seed'] ?? null) : is_array($session['questions'] ?? null));

        return $isValid ? $session : null;
    }
}

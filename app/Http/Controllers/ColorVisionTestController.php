<?php

namespace App\Http\Controllers;

use App\ColorVision\PlateGenerator;
use App\Http\Requests\GradeColorVisionRequest;
use App\Support\SessionToken;
use App\Support\TestCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Random\Randomizer;

class ColorVisionTestController extends Controller
{
    private const SLUG = 'buta-warna';

    /**
     * Show the introduction, screen preparation steps and both test lengths.
     */
    public function show(): View
    {
        return view('pages.color-vision.show', ['test' => $this->test()]);
    }

    /**
     * Start a session of the chosen length: the demonstration plate first, then shuffled protan and deutan plates.
     */
    public function take(Request $request): View
    {
        $test = $this->test();
        $modeName = $request->query('mode');

        abort_unless(is_string($modeName) && isset($test['modes'][$modeName]), 404);

        $plates = $this->newPlates($test, $test['modes'][$modeName]['plates']);

        // The numbers only travel inside the encrypted token; the SVGs contain dots, not text.
        return view('pages.color-vision.take', [
            'test' => $test,
            'plates' => array_map(fn (array $plate): string => PlateGenerator::render($plate['number'], $plate['type'], $plate['seed']), $plates),
            'token' => SessionToken::encrypt(['test' => self::SLUG, 'mode' => $modeName, 'plates' => $plates]),
        ]);
    }

    /**
     * Compare the answers with the plates and render the result without saving anything.
     */
    public function grade(GradeColorVisionRequest $request): View|RedirectResponse
    {
        $test = $this->test();
        $token = $request->validated('token');
        $session = $this->decodeToken($token, $test);

        if ($session === null) {
            return $this->invalidSession('color-vision.show');
        }

        $answers = $request->validated('answers', []);
        $results = collect($session['plates'])->map(function (array $plate, int $index) use ($answers): array {
            $answer = filled($answers[$index] ?? null) ? (string) (int) $answers[$index] : null;

            return $plate + [
                'answer' => $answer,
                'correct' => $answer === $plate['number'],
                'svg' => PlateGenerator::render($plate['number'], $plate['type'], $plate['seed']),
            ];
        });

        $testPlates = $results->slice(1);
        $errorCount = $testPlates->where('correct', false)->count();

        return view('pages.color-vision.result', [
            'attemptId' => SessionToken::attemptId($token),
            'test' => $test,
            'modeName' => $session['mode'],
            'results' => $results,
            'testPlateCount' => $testPlates->count(),
            'errorCount' => $errorCount,
            'verdict' => match (true) {
                ! $results->first()['correct'] => 'tidak-dinilai',
                $errorCount === 0 => 'tidak-ada-tanda',
                $errorCount <= $test['modes'][$session['mode']]['retry_errors'] => 'ulangi',
                default => 'periksakan',
            },
        ]);
    }

    /**
     * The colour vision test from config/psikotes.php, or 404 while it is not available.
     *
     * @return array{slug: string, name: string, category: string, description: string, format: string, status: string, demo_number: string, modes: array<string, array{plates: int, retry_errors: int}>, numbers: list<string>}
     */
    private function test(): array
    {
        return TestCatalog::available(self::SLUG, TestCatalog::FORMAT_COLOR_PLATES);
    }

    /**
     * The demonstration plate followed by the test plates.
     *
     * @param  array{demo_number: string, numbers: list<string>}  $test
     * @return list<array{type: string, number: string, seed: int}>
     */
    private function newPlates(array $test, int $count): array
    {
        $random = new Randomizer;
        $types = $this->plateTypes($random, $count);
        $numbers = $this->plateNumbers($random, $test['numbers'], $count);

        $plates = [['type' => 'demo', 'number' => $test['demo_number'], 'seed' => $random->getInt(1, PHP_INT_MAX)]];
        foreach ($types as $index => $type) {
            $plates[] = ['type' => $type, 'number' => $numbers[$index], 'seed' => $random->getInt(1, PHP_INT_MAX)];
        }

        return $plates;
    }

    /**
     * Protan and deutan plates in equal shares (protan gets the odd one), shuffled.
     *
     * @return list<string>
     */
    private function plateTypes(Randomizer $random, int $count): array
    {
        return $random->shuffleArray([
            ...array_fill(0, (int) ceil($count / 2), 'protan'),
            ...array_fill(0, intdiv($count, 2), 'deutan'),
        ]);
    }

    /**
     * A number per plate, without repeats whenever the list is long enough.
     *
     * @param  list<string>  $numbers
     * @return list<string>
     */
    private function plateNumbers(Randomizer $random, array $numbers, int $count): array
    {
        if (count($numbers) >= $count) {
            return $random->shuffleArray($numbers);
        }

        return array_map(fn (): string => $numbers[$random->getInt(0, count($numbers) - 1)], range(1, $count));
    }

    /**
     * @param  array{modes: array<string, array{plates: int, retry_errors: int}>}  $test
     * @return array{test: string, mode: string, plates: list<array{type: string, number: string, seed: int}>}|null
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

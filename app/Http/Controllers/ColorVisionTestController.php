<?php

namespace App\Http\Controllers;

use App\ColorVision\PlateGenerator;
use App\Http\Requests\GradeColorVisionRequest;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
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
        $token = Crypt::encryptString(json_encode(['test' => self::SLUG, 'mode' => $modeName, 'plates' => $plates]));

        return view('pages.color-vision.take', [
            'test' => $test,
            'plates' => array_map(fn (array $plate): string => PlateGenerator::render($plate['number'], $plate['type'], $plate['seed']), $plates),
            'token' => $token,
        ]);
    }

    /**
     * Compare the answers with the plates and render the result without saving anything.
     */
    public function grade(GradeColorVisionRequest $request): View|RedirectResponse
    {
        $test = $this->test();
        $session = $this->decodeToken($request->validated('token'), $test);

        if ($session === null) {
            return to_route('color-vision.show')
                ->with('status', 'Sesi tes tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');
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
            'attemptId' => hash('xxh128', $request->validated('token')),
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
        $test = collect(config('psikotes.tests'))->firstWhere('slug', self::SLUG);

        abort_unless($test !== null && $test['format'] === 'pelat-warna' && $test['status'] === 'tersedia', 404);

        return $test;
    }

    /**
     * @param  array{demo_number: string, numbers: list<string>}  $test
     * @return list<array{type: string, number: string, seed: int}>
     */
    private function newPlates(array $test, int $count): array
    {
        $random = new Randomizer;
        $types = $random->shuffleArray([
            ...array_fill(0, (int) ceil($count / 2), 'protan'),
            ...array_fill(0, intdiv($count, 2), 'deutan'),
        ]);

        // Avoid repeating a number within one session whenever the list is long enough.
        $numbers = count($test['numbers']) >= $count
            ? $random->shuffleArray($test['numbers'])
            : array_map(fn (): string => $test['numbers'][$random->getInt(0, count($test['numbers']) - 1)], range(1, $count));

        $plates = [['type' => 'demo', 'number' => $test['demo_number'], 'seed' => $random->getInt(1, PHP_INT_MAX)]];
        foreach ($types as $index => $type) {
            $plates[] = ['type' => $type, 'number' => $numbers[$index], 'seed' => $random->getInt(1, PHP_INT_MAX)];
        }

        return $plates;
    }

    /**
     * @param  array{modes: array<string, array{plates: int, retry_errors: int}>}  $test
     * @return array{test: string, mode: string, plates: list<array{type: string, number: string, seed: int}>}|null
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

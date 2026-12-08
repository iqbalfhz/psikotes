<?php

namespace App\Http\Controllers;

use App\ColorVision\PlateGenerator;
use App\Http\Requests\GradeColorVisionRequest;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;
use Random\Randomizer;

class ColorVisionTestController extends Controller
{
    private const SLUG = 'buta-warna';

    /** Wrong test plates up to this count suggest repeating the test rather than seeing a doctor. */
    private const RETRY_ERROR_LIMIT = 2;

    /**
     * Show the introduction and screen preparation steps.
     */
    public function show(): View
    {
        return view('pages.color-vision.show', ['test' => $this->test()]);
    }

    /**
     * Start a session: the demonstration plate first, then shuffled protan and deutan plates.
     */
    public function take(): View
    {
        $test = $this->test();
        $plates = $this->newPlates($test);

        // The numbers only travel inside the encrypted token; the SVGs contain dots, not text.
        $token = Crypt::encryptString(json_encode(['test' => self::SLUG, 'plates' => $plates]));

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
        $plates = $this->decodeToken($request->validated('token'));

        if ($plates === null) {
            return to_route('color-vision.show')
                ->with('status', 'Sesi tes tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');
        }

        $answers = $request->validated('answers', []);
        $results = collect($plates)->map(function (array $plate, int $index) use ($answers): array {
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
            'results' => $results,
            'testPlateCount' => $testPlates->count(),
            'errorCount' => $errorCount,
            'verdict' => match (true) {
                ! $results->first()['correct'] => 'tidak-dinilai',
                $errorCount === 0 => 'tidak-ada-tanda',
                $errorCount <= self::RETRY_ERROR_LIMIT => 'ulangi',
                default => 'periksakan',
            },
        ]);
    }

    /**
     * The colour vision test from config/psikotes.php, or 404 while it is not available.
     *
     * @return array{slug: string, name: string, category: string, description: string, format: string, status: string, demo_number: string, test_plate_count: int, numbers: list<string>}
     */
    private function test(): array
    {
        $test = collect(config('psikotes.tests'))->firstWhere('slug', self::SLUG);

        abort_unless($test !== null && $test['format'] === 'pelat-warna' && $test['status'] === 'tersedia', 404);

        return $test;
    }

    /**
     * @param  array{demo_number: string, test_plate_count: int, numbers: list<string>}  $test
     * @return list<array{type: string, number: string, seed: int}>
     */
    private function newPlates(array $test): array
    {
        $random = new Randomizer;
        $count = $test['test_plate_count'];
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
     * @return list<array{type: string, number: string, seed: int}>|null
     */
    private function decodeToken(string $token): ?array
    {
        try {
            $session = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            return null;
        }

        return is_array($session) && ($session['test'] ?? null) === self::SLUG ? $session['plates'] : null;
    }
}

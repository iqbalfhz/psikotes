<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * The tests listed in config/psikotes.php; `format` picks the engine that runs a test.
 */
final class TestCatalog
{
    public const STATUS_AVAILABLE = 'tersedia';

    public const FORMAT_MULTIPLE_CHOICE = 'pilihan-ganda';

    public const FORMAT_COLOR_PLATES = 'pelat-warna';

    public const FORMAT_KRAEPELIN = 'koran';

    public const FORMAT_FIGURES = 'gambar';

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public static function all(): Collection
    {
        return collect(config('psikotes.tests'));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $slug): ?array
    {
        return self::all()->firstWhere('slug', $slug);
    }

    /**
     * Multiple-choice tests without a generator draw their questions from the admin "Bank soal".
     *
     * @param  array{format: string, generator?: class-string}  $test
     */
    public static function usesQuestionBank(array $test): bool
    {
        return $test['format'] === self::FORMAT_MULTIPLE_CHOICE && ! isset($test['generator']);
    }

    /**
     * The test when it runs on the given engine and is open to visitors, or abort with 404.
     *
     * @return array<string, mixed>
     */
    public static function available(string $slug, string $format): array
    {
        $test = self::find($slug);

        abort_unless($test !== null && $test['format'] === $format && $test['status'] === self::STATUS_AVAILABLE, 404);

        return $test;
    }
}

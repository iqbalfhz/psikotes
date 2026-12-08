<?php

namespace App\DataComparison;

use App\Arithmetic\QuestionDeck;
use App\Models\Question;
use App\Support\Chance;
use DateTimeImmutable;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Builds clerical accuracy questions from a seed: one piece of data and five options, of which four differ by a single edit.
 *
 * Every word list is plain ASCII, so the data can be handled byte by byte.
 */
final class QuestionGenerator
{
    public const KINDS = ['nama', 'alamat', 'telepon', 'rekening', 'kode', 'nominal', 'tanggal'];

    /** Kinds whose distractors may drop or double a letter; numbers, codes and amounts keep their length. */
    private const TEXT_KINDS = ['nama', 'alamat', 'tanggal'];

    /** Labels that are never edited: an impossible label would give a distractor away without any comparing. */
    private const FIXED_LABELS = [
        'alamat' => '/^Jl\.|No\./',
        'telepon' => '/^08/',
        'nominal' => '/^Rp/',
        'tanggal' => '/pukul/',
    ];

    /** Shortest word in which a letter may be dropped or doubled. */
    private const MIN_WORD_LENGTH = 3;

    private const DIGITS = '0123456789';

    private const LOWERCASE = 'abcdefghijklmnopqrstuvwxyz';

    /** Without I and O, which pass for 1 and 0. */
    private const UPPERCASE = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const FIRST_NAMES = [
        'Agus', 'Ahmad', 'Ayu', 'Bayu', 'Budi', 'Citra', 'Dewi', 'Dimas', 'Eka', 'Fajar', 'Fitri', 'Galih', 'Gita', 'Hendra', 'Indah',
        'Joko', 'Kartika', 'Lestari', 'Maya', 'Nanda', 'Nur', 'Putri', 'Rahmawati', 'Rizky', 'Sekar', 'Siti', 'Taufik', 'Wahyu', 'Yogi', 'Yuni',
    ];

    private const LAST_NAMES = [
        'Gunawan', 'Halim', 'Hasibuan', 'Hidayat', 'Hutapea', 'Kusuma', 'Lubis', 'Nasution', 'Nugroho', 'Permana', 'Pratama', 'Purnomo',
        'Rahman', 'Ramadhan', 'Santoso', 'Saputra', 'Setiawan', 'Simanjuntak', 'Siregar', 'Sitompul', 'Susanto', 'Utami', 'Wibowo', 'Wijaya',
    ];

    private const STREETS = [
        'Ahmad Yani', 'Cempaka', 'Diponegoro', 'Flamboyan', 'Gajah Mada', 'Gatot Subroto', 'Hayam Wuruk', 'Imam Bonjol', 'Kartini', 'Kenanga',
        'Melati', 'Merdeka', 'Pahlawan', 'Pattimura', 'Pemuda', 'Siliwangi', 'Sudirman', 'Teuku Umar', 'Veteran',
    ];

    /** City => the first two digits of its postal codes. */
    private const CITIES = [
        'Bandung' => 40, 'Banjarmasin' => 70, 'Denpasar' => 80, 'Makassar' => 90, 'Malang' => 65, 'Manado' => 95, 'Medan' => 20,
        'Padang' => 25, 'Palembang' => 30, 'Pontianak' => 78, 'Semarang' => 50, 'Surabaya' => 60, 'Yogyakarta' => 55,
    ];

    private const CODE_PREFIXES = ['BRG', 'FKT', 'KRM', 'PSN', 'SPB', 'TRX'];

    /** Keyed like DateTimeImmutable::format('N') and format('n'). */
    private const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /** Dates fall within six years from this day, at office hours. */
    private const EARLIEST_DATE = '2021-01-01';

    private const DATE_SPAN_DAYS = 6 * 365;

    private const OFFICE_OPENS = 7;

    private const OFFICE_CLOSES = 17;

    private const HOURS_PER_DAY = 24;

    private const MINUTES_PER_HOUR = 60;

    /** Years are written 20xx. */
    private const CENTURY = '20';

    /**
     * @return list<array{kind: string, body: string, options: array<string, string>, answer: string, explanation: string}>
     */
    public static function questions(int $seed, int $count): array
    {
        $random = new Randomizer(new Xoshiro256StarStar($seed));

        return QuestionDeck::deal($random, self::KINDS, $count, fn (string $kind): array => self::question($random, $kind));
    }

    /**
     * @return array{kind: string, body: string, options: array<string, string>, answer: string, explanation: string}
     */
    private static function question(Randomizer $random, string $kind): array
    {
        $data = match ($kind) {
            'nama' => self::name($random),
            'alamat' => self::address($random),
            'telepon' => self::phoneNumber($random),
            'rekening' => self::accountNumber($random),
            'kode' => self::itemCode($random),
            'nominal' => self::amount($random),
            'tanggal' => self::dateTime($random),
        };
        $distractors = self::distractors($random, $kind, $data);
        $options = array_combine(Question::OPTION_KEYS, $random->shuffleArray([$data, ...$distractors]));
        $answer = array_search($data, $options, true);

        return [
            'kind' => $kind,
            'body' => $data,
            'options' => $options,
            'answer' => $answer,
            'explanation' => self::explanation($data, $options, $answer),
        ];
    }

    private static function name(Randomizer $random): string
    {
        $names = [self::pick($random, self::FIRST_NAMES)];
        if (Chance::coinFlip($random)) {
            $names[] = self::pick($random, array_values(array_diff(self::FIRST_NAMES, $names)));
        }
        $names[] = self::pick($random, self::LAST_NAMES);

        return implode(' ', $names);
    }

    private static function address(Randomizer $random): string
    {
        $city = self::pick($random, array_keys(self::CITIES));
        $street = self::pick($random, self::STREETS);
        $houseNumber = $random->getInt(1, 199);
        $postalCode = sprintf('%d%03d', self::CITIES[$city], $random->getInt(100, 999));

        return "Jl. {$street} No. {$houseNumber}, {$city} {$postalCode}";
    }

    private static function phoneNumber(Randomizer $random): string
    {
        return sprintf('08%02d-%04d-%04d', $random->getInt(11, 59), $random->getInt(0, 9999), $random->getInt(0, 9999));
    }

    private static function accountNumber(Randomizer $random): string
    {
        return sprintf('%04d %04d %04d', $random->getInt(0, 9999), $random->getInt(0, 9999), $random->getInt(0, 9999));
    }

    private static function itemCode(Randomizer $random): string
    {
        $prefix = self::pick($random, self::CODE_PREFIXES);
        $batch = $random->getInt(10, 99).self::randomLetter($random);
        $serial = sprintf('%04d', $random->getInt(0, 9999));
        $suffix = self::randomLetter($random).self::randomLetter($random);

        return "{$prefix}-{$batch}-{$serial}-{$suffix}";
    }

    private static function amount(Randomizer $random): string
    {
        return 'Rp '.number_format($random->getInt(100_000, 9_999_999), 0, ',', '.');
    }

    private static function dateTime(Randomizer $random): string
    {
        $date = (new DateTimeImmutable(self::EARLIEST_DATE))->modify('+'.$random->getInt(0, self::DATE_SPAN_DAYS).' days');
        $hour = $random->getInt(self::OFFICE_OPENS, self::OFFICE_CLOSES);
        $minute = $random->getInt(0, 59);

        return sprintf(
            '%s, %d %s %d pukul %02d.%02d',
            self::DAYS[(int) $date->format('N')],
            (int) $date->format('j'),
            self::MONTHS[(int) $date->format('n')],
            (int) $date->format('Y'),
            $hour,
            $minute,
        );
    }

    /**
     * The characters of the data with its fixed labels blanked out, so no edit lands on them.
     *
     * @return list<string>
     */
    private static function withoutFixedLabels(string $kind, string $data): array
    {
        if (! isset(self::FIXED_LABELS[$kind])) {
            return str_split($data);
        }

        return str_split(preg_replace_callback(self::FIXED_LABELS[$kind], fn (array $label): string => str_repeat(' ', strlen($label[0])), $data));
    }

    /**
     * Distinct near misses, each one edit away from the data and each edited at its own position.
     *
     * @return list<string>
     */
    private static function distractors(Randomizer $random, string $kind, string $data): array
    {
        $characters = str_split($data);
        $editable = self::withoutFixedLabels($kind, $data);
        $edits = in_array($kind, self::TEXT_KINDS, true) ? ['ganti', 'tukar', 'hilang', 'ganda'] : ['ganti', 'tukar'];
        $distractorCount = count(Question::OPTION_KEYS) - 1;
        $usedPositions = [];
        $distractors = [];

        while (count($distractors) < $distractorCount) {
            $edit = self::pick($random, $edits);
            $positions = array_values(array_diff(self::editablePositions($editable, $edit), $usedPositions));
            if ($positions === []) {
                continue;
            }

            $position = self::pick($random, $positions);
            $distractor = self::applyEdit($random, $characters, $edit, $position);
            if ($distractor === $data || in_array($distractor, $distractors, true) || ! self::isPossible($kind, $distractor, $data)) {
                continue;
            }

            $usedPositions[] = $position;
            $distractors[] = $distractor;
        }

        return $distractors;
    }

    /**
     * Whether an edited value could still be real: amounts, house numbers and postal codes never start with 0, and dates exist.
     */
    private static function isPossible(string $kind, string $candidate, string $data): bool
    {
        return match ($kind) {
            'nominal' => preg_match('/^Rp [1-9]/', $candidate) === 1,
            'alamat' => preg_match('/ No\. [1-9]\d*, .+ [1-9]\d{4}$/', $candidate) === 1,
            'tanggal' => self::isRealDateTime($candidate, $data),
            default => true,
        };
    }

    private static function isRealDateTime(string $candidate, string $data): bool
    {
        // One edit never changes both the month name and a number, so the month is read from the data.
        preg_match('/ ([A-Za-z]+) \d{4} pukul/', $data, $month);
        preg_match('/, (\d+) [A-Za-z]+ (\d{4}) pukul (\d{2})\.(\d{2})$/', $candidate, $parts);
        [, $day, $year, $hour, $minute] = $parts;

        return ! str_starts_with($day, '0')
            && checkdate(array_search($month[1], self::MONTHS, true), (int) $day, (int) $year)
            && str_starts_with($year, self::CENTURY)
            && (int) $hour < self::HOURS_PER_DAY
            && (int) $minute < self::MINUTES_PER_HOUR;
    }

    /**
     * Positions an edit may start at: any letter or digit for a swap of one character, a neighbour of the same class for a
     * transposition, and a lowercase letter in a word of MIN_WORD_LENGTH or more for dropping or doubling.
     *
     * @param  list<string>  $characters
     * @return list<int>
     */
    private static function editablePositions(array $characters, string $edit): array
    {
        $positions = array_keys($characters);

        return array_values(array_filter($positions, fn (int $position): bool => match ($edit) {
            'ganti' => self::characterSet($characters[$position]) !== null,
            'tukar' => isset($characters[$position + 1])
                && self::characterSet($characters[$position]) !== null
                && self::characterSet($characters[$position]) === self::characterSet($characters[$position + 1])
                && $characters[$position] !== $characters[$position + 1],
            'hilang', 'ganda' => ctype_lower($characters[$position]) && self::wordLength($characters, $position) >= self::MIN_WORD_LENGTH,
        }));
    }

    /**
     * @param  list<string>  $characters
     */
    private static function applyEdit(Randomizer $random, array $characters, string $edit, int $position): string
    {
        $edited = match ($edit) {
            'ganti' => array_replace($characters, [$position => self::replacement($random, $characters[$position])]),
            'tukar' => array_replace($characters, [$position => $characters[$position + 1], $position + 1 => $characters[$position]]),
            'hilang' => [...array_slice($characters, 0, $position), ...array_slice($characters, $position + 1)],
            'ganda' => [...array_slice($characters, 0, $position + 1), ...array_slice($characters, $position)],
        };

        return implode('', $edited);
    }

    /**
     * Another character of the same kind, so a letter never turns into a look-alike digit or the other way round.
     */
    private static function replacement(Randomizer $random, string $character): string
    {
        return self::pick($random, array_values(array_diff(str_split(self::characterSet($character)), [$character])));
    }

    /**
     * The characters a letter or digit may be swapped with, or null for spaces and punctuation, which are never edited.
     */
    private static function characterSet(string $character): ?string
    {
        return match (true) {
            ctype_digit($character) => self::DIGITS,
            ctype_lower($character) => self::LOWERCASE,
            ctype_upper($character) => self::UPPERCASE,
            default => null,
        };
    }

    /**
     * Length of the run of letters around a position.
     *
     * @param  list<string>  $characters
     */
    private static function wordLength(array $characters, int $position): int
    {
        $start = $position;
        while ($start > 0 && ctype_alpha($characters[$start - 1])) {
            $start--;
        }

        $end = $position;
        while (isset($characters[$end + 1]) && ctype_alpha($characters[$end + 1])) {
            $end++;
        }

        return $end - $start + 1;
    }

    /**
     * @param  array<string, string>  $options
     */
    private static function explanation(string $data, array $options, string $answer): string
    {
        $dataParts = self::parts($data);
        $differences = [];

        foreach ($options as $key => $option) {
            if ($key === $answer) {
                continue;
            }

            $optionParts = self::parts($option);
            $index = array_key_first(array_diff_assoc($dataParts, $optionParts));
            $differences[] = "{$key}: \"{$dataParts[$index]}\" tertulis \"{$optionParts[$index]}\".";
        }

        return "Yang sama persis adalah {$answer}. ".implode(' ', $differences);
    }

    /**
     * The words and numbers of a text without its spaces and punctuation; an edit always changes exactly one of them.
     *
     * @return list<string>
     */
    private static function parts(string $text): array
    {
        return preg_split('/[^A-Za-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY);
    }

    private static function randomLetter(Randomizer $random): string
    {
        return self::pick($random, str_split(self::UPPERCASE));
    }

    /**
     * @template T
     *
     * @param  list<T>  $items
     * @return T
     */
    private static function pick(Randomizer $random, array $items): mixed
    {
        return $items[$random->getInt(0, count($items) - 1)];
    }
}

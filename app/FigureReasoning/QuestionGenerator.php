<?php

namespace App\FigureReasoning;

use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Builds figure series and figure analogy questions from a seed.
 *
 * A figure is a shape repeated 1–5 times with a rotation (degrees, clockwise) and a fill.
 * Every distractor differs from the answer, so exactly one option follows the rule.
 */
final class QuestionGenerator
{
    public const SHAPES = ['panah', 'segitiga', 'el'];

    public const FILLS = ['kosong', 'arsir', 'penuh'];

    public const OPTION_KEYS = ['A', 'B', 'C', 'D', 'E'];

    /**
     * @return list<array{type: string, prompt: list<array{shape: string, count: int, rotation: int, fill: string}>, options: array<string, array{shape: string, count: int, rotation: int, fill: string}>, answer: string, explanation: string}>
     */
    public static function questions(int $seed, int $count): array
    {
        $random = new Randomizer(new Xoshiro256StarStar($seed));

        return array_map(
            fn (int $index): array => $index % 2 === 0 ? self::series($random) : self::analogy($random),
            range(0, $count - 1),
        );
    }

    /**
     * Four figures that change by fixed steps; the fifth is the answer.
     *
     * @return array{type: string, prompt: list<array{shape: string, count: int, rotation: int, fill: string}>, options: array<string, array{shape: string, count: int, rotation: int, fill: string}>, answer: string, explanation: string}
     */
    private static function series(Randomizer $random): array
    {
        $shape = self::pick($random, self::SHAPES);
        $rules = self::pickRules($random);
        $rotationStep = in_array('rotation', $rules, true) ? self::pick($random, self::rotationSteps($shape)) : 0;
        $countStep = in_array('count', $rules, true) ? 1 : 0;
        $fillStep = in_array('fill', $rules, true) ? 1 : 0;

        $start = [
            'shape' => $shape,
            'count' => $countStep === 1 ? 1 : $random->getInt(1, 3),
            'rotation' => self::pick($random, self::rotations($shape)),
            'fill' => self::pick($random, self::FILLS),
        ];
        $terms = array_map(fn (int $step): array => self::change($start, $step * $rotationStep, $step * $countStep, $step * $fillStep), range(0, 4));
        $answer = $terms[4];

        $distractors = [
            $terms[3],
            self::change($answer, $rotationStep !== 0 ? $rotationStep : 90, 0, 0),
            self::change($answer, $rotationStep !== 0 ? -2 * $rotationStep : -90, 0, 0),
            self::change($answer, 0, $answer['count'] < 5 ? 1 : -1, 0),
            self::change($answer, 0, 0, 1),
            self::change($answer, 0, 0, 2),
        ];

        $parts = array_filter([
            $rotationStep !== 0 ? 'bangun berputar '.abs($rotationStep).'° '.($rotationStep > 0 ? 'searah' : 'berlawanan arah').' jarum jam' : null,
            $countStep !== 0 ? 'jumlahnya bertambah satu' : null,
            $fillStep !== 0 ? 'isiannya berganti berurutan: kosong, arsir, penuh, lalu kembali ke kosong' : null,
        ]);

        return self::question($random, 'deret', array_slice($terms, 0, 4), $answer, $distractors, 'Setiap langkah, '.implode(' dan ', $parts).'.');
    }

    /**
     * A : B = C : ?, where the change from A to B has to be applied to C.
     *
     * @return array{type: string, prompt: list<array{shape: string, count: int, rotation: int, fill: string}>, options: array<string, array{shape: string, count: int, rotation: int, fill: string}>, answer: string, explanation: string}
     */
    private static function analogy(Randomizer $random): array
    {
        $rules = self::pickRules($random);
        // A turned arrow or triangle can also be read as a mirror image; the L has unequal legs, so its turn is unambiguous.
        [$firstShape, $secondShape] = in_array('rotation', $rules, true)
            ? ['el', self::pick($random, ['panah', 'segitiga'])]
            : array_slice($random->shuffleArray(self::SHAPES), 0, 2);
        $rotation = in_array('rotation', $rules, true)
            ? self::pick($random, array_values(array_intersect(self::rotationSteps($firstShape), self::rotationSteps($secondShape))))
            : 0;
        $countStep = in_array('count', $rules, true) ? 1 : 0;
        $fromFill = self::pick($random, self::FILLS);
        $toFill = in_array('fill', $rules, true) ? self::pick($random, array_values(array_diff(self::FILLS, [$fromFill]))) : $fromFill;

        $first = ['shape' => $firstShape, 'count' => $random->getInt(1, 4), 'rotation' => self::pick($random, self::rotations($firstShape)), 'fill' => $fromFill];
        $third = ['shape' => $secondShape, 'count' => $random->getInt(1, 4), 'rotation' => self::pick($random, self::rotations($secondShape)), 'fill' => $fromFill];
        // Assign the fill in place so the keys keep their order; options are compared with ===.
        $transform = function (array $figure) use ($rotation, $countStep, $toFill): array {
            $changed = self::change($figure, $rotation, $countStep, 0);
            $changed['fill'] = $toFill;

            return $changed;
        };
        $second = $transform($first);
        $answer = $transform($third);

        $distractors = [
            $third,
            $second,
            self::change($answer, $rotation !== 0 ? -2 * $rotation : 90, 0, 0),
            self::change($answer, $rotation !== 0 ? -$rotation : 180, 0, 0),
            self::change($answer, 0, $answer['count'] < 5 ? 1 : -1, 0),
            self::change($answer, 0, 0, 1),
        ];

        $parts = array_filter([
            $rotation !== 0 ? 'bangun diputar '.abs($rotation).'° '.($rotation > 0 ? 'searah' : 'berlawanan arah').' jarum jam' : null,
            $countStep !== 0 ? 'jumlah bangun bertambah satu' : null,
            $toFill !== $fromFill ? "isiannya berubah dari {$fromFill} menjadi {$toFill}" : null,
        ]);
        $explanation = 'Dari gambar pertama ke gambar kedua, '.implode(' dan ', $parts).'. Perubahan yang sama diterapkan ke gambar ketiga.';

        return self::question($random, 'analogi', [$first, $second, $third], $answer, $distractors, $explanation);
    }

    /**
     * Place the answer and four distinct distractors under random option keys.
     *
     * @param  list<array{shape: string, count: int, rotation: int, fill: string}>  $prompt
     * @param  array{shape: string, count: int, rotation: int, fill: string}  $answer
     * @param  list<array{shape: string, count: int, rotation: int, fill: string}>  $candidates  In order of preference.
     * @return array{type: string, prompt: list<array{shape: string, count: int, rotation: int, fill: string}>, options: array<string, array{shape: string, count: int, rotation: int, fill: string}>, answer: string, explanation: string}
     */
    private static function question(Randomizer $random, string $type, array $prompt, array $answer, array $candidates, string $explanation): array
    {
        $distractors = [];
        foreach ($candidates as $candidate) {
            if ($candidate !== $answer && ! in_array($candidate, $distractors, true) && count($distractors) < 4) {
                $distractors[] = $candidate;
            }
        }

        $options = $random->shuffleArray([$answer, ...$distractors]);

        return [
            'type' => $type,
            'prompt' => $prompt,
            'options' => array_combine(self::OPTION_KEYS, $options),
            'answer' => self::OPTION_KEYS[array_search($answer, $options, true)],
            'explanation' => $explanation,
        ];
    }

    /**
     * @param  array{shape: string, count: int, rotation: int, fill: string}  $figure
     * @return array{shape: string, count: int, rotation: int, fill: string}
     */
    private static function change(array $figure, int $rotation, int $count, int $fillSteps): array
    {
        return [
            'shape' => $figure['shape'],
            'count' => $figure['count'] + $count,
            'rotation' => (($figure['rotation'] + $rotation) % 360 + 360) % 360,
            'fill' => self::FILLS[(array_search($figure['fill'], self::FILLS, true) + $fillSteps) % 3],
        ];
    }

    /**
     * One or two of the three changeable attributes.
     *
     * @return list<string>
     */
    private static function pickRules(Randomizer $random): array
    {
        return array_slice($random->shuffleArray(['rotation', 'count', 'fill']), 0, $random->getInt(1, 2));
    }

    /**
     * L shapes turned by 45° read as chevrons, so they only turn in quarter turns.
     *
     * @return list<int>
     */
    private static function rotationSteps(string $shape): array
    {
        return $shape === 'el' ? [90, -90] : [45, -45, 90, -90];
    }

    /**
     * @return list<int>
     */
    private static function rotations(string $shape): array
    {
        return range(0, 315, $shape === 'el' ? 90 : 45);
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

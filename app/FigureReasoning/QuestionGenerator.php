<?php

namespace App\FigureReasoning;

use App\Models\Question;
use App\Support\Chance;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Builds figure series, figure analogy and odd-one-out questions from a seed.
 *
 * A figure is a shape repeated 1 to FigureRenderer::MAX_COUNT times with a rotation (degrees, clockwise), a fill,
 * and whether it is mirrored. Every distractor differs from the answer, so exactly one option follows the rule.
 */
final class QuestionGenerator
{
    public const SHAPES = ['panah', 'segitiga', 'el', 'bendera', 'setengah-lingkaran'];

    public const FILLS = ['kosong', 'arsir', 'penuh'];

    /**
     * Question types in the order they take turns.
     */
    public const TYPES = ['deret', 'analogi', 'beda'];

    /**
     * Shapes without a mirror axis: their mirror image cannot be turned back into the original.
     */
    private const ASYMMETRIC_SHAPES = ['el', 'bendera'];

    private const SHAPE_NAMES = ['panah' => 'panah', 'segitiga' => 'segitiga', 'el' => 'huruf L', 'bendera' => 'bendera', 'setengah-lingkaran' => 'setengah lingkaran'];

    private const EIGHTH_TURN = 45;

    private const QUARTER_TURN = 90;

    private const HALF_TURN = 180;

    private const FULL_TURN = 360;

    private const UPRIGHT_TURNS = [0, 90, 180, 270];

    private const DIAGONAL_TURNS = [45, 135, 225, 315];

    /**
     * Figures shown before the blank in a series.
     */
    private const SHOWN_IN_SERIES = 4;

    /**
     * Figures in an odd-one-out question: four that share something and the odd one.
     */
    private const ODD_ONE_OUT_FIGURES = 5;

    /**
     * @return list<array{type: string, prompt: list<array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>, options: array<string, array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>, answer: string, explanation: string}>
     */
    public static function questions(int $seed, int $count): array
    {
        $random = new Randomizer(new Xoshiro256StarStar($seed));

        return array_map(
            fn (int $index): array => match (self::TYPES[$index % count(self::TYPES)]) {
                'deret' => self::series($random),
                'analogi' => self::analogy($random),
                'beda' => self::oddOneOut($random),
            },
            range(0, $count - 1),
        );
    }

    /**
     * Four figures that change by fixed steps; the fifth is the answer.
     *
     * @return array{type: string, prompt: list<array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>, options: array<string, array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>, answer: string, explanation: string}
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
            'mirror' => false,
        ];
        $terms = array_map(fn (int $step): array => self::change($start, $step * $rotationStep, $step * $countStep, $step * $fillStep), range(0, self::SHOWN_IN_SERIES));
        $answer = $terms[self::SHOWN_IN_SERIES];

        $distractors = [
            $terms[self::SHOWN_IN_SERIES - 1],
            self::change($answer, $rotationStep !== 0 ? $rotationStep : self::QUARTER_TURN, 0, 0),
            self::change($answer, $rotationStep !== 0 ? -2 * $rotationStep : -self::QUARTER_TURN, 0, 0),
            self::change($answer, 0, self::oneMoreOrLess($answer['count']), 0),
            self::change($answer, 0, 0, 1),
            self::change($answer, 0, 0, 2),
        ];

        $parts = array_filter([
            $rotationStep !== 0 ? 'bangun berputar '.self::turnText($rotationStep) : null,
            $countStep !== 0 ? 'jumlahnya bertambah satu' : null,
            $fillStep !== 0 ? 'isiannya berganti berurutan: kosong, arsir, penuh, lalu kembali ke kosong' : null,
        ]);

        return self::question($random, 'deret', array_slice($terms, 0, self::SHOWN_IN_SERIES), $answer, $distractors, 'Setiap langkah, '.implode(' dan ', $parts).'.');
    }

    /**
     * A : B = C : ?, where the change from A to B has to be applied to C.
     *
     * @return array{type: string, prompt: list<array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>, options: array<string, array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>, answer: string, explanation: string}
     */
    private static function analogy(Randomizer $random): array
    {
        $rules = self::pickRules($random);
        // A turned symmetric shape can also be read as a mirror image, so the turn is shown on an asymmetric one.
        if (in_array('rotation', $rules, true)) {
            $firstShape = self::pick($random, self::ASYMMETRIC_SHAPES);
            $secondShape = self::pick($random, array_values(array_diff(self::SHAPES, [$firstShape])));
        } else {
            [$firstShape, $secondShape] = array_slice($random->shuffleArray(self::SHAPES), 0, 2);
        }
        $rotation = in_array('rotation', $rules, true)
            ? self::pick($random, array_values(array_intersect(self::rotationSteps($firstShape), self::rotationSteps($secondShape))))
            : 0;
        $countStep = in_array('count', $rules, true) ? 1 : 0;
        $fromFill = self::pick($random, self::FILLS);
        $toFill = in_array('fill', $rules, true) ? self::pick($random, array_values(array_diff(self::FILLS, [$fromFill]))) : $fromFill;

        // Counts leave room for one more, in case the rule adds one.
        $maxStartCount = FigureRenderer::MAX_COUNT - 1;
        $first = ['shape' => $firstShape, 'count' => $random->getInt(1, $maxStartCount), 'rotation' => self::pick($random, self::rotations($firstShape)), 'fill' => $fromFill, 'mirror' => false];
        $third = ['shape' => $secondShape, 'count' => $random->getInt(1, $maxStartCount), 'rotation' => self::pick($random, self::rotations($secondShape)), 'fill' => $fromFill, 'mirror' => false];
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
            self::change($answer, $rotation !== 0 ? -2 * $rotation : self::QUARTER_TURN, 0, 0),
            self::change($answer, $rotation !== 0 ? -$rotation : self::HALF_TURN, 0, 0),
            self::change($answer, 0, self::oneMoreOrLess($answer['count']), 0),
            self::change($answer, 0, 0, 1),
        ];

        $parts = array_filter([
            $rotation !== 0 ? 'bangun diputar '.self::turnText($rotation) : null,
            $countStep !== 0 ? 'jumlah bangun bertambah satu' : null,
            $toFill !== $fromFill ? "isiannya berubah dari {$fromFill} menjadi {$toFill}" : null,
        ]);
        $explanation = 'Dari gambar pertama ke gambar kedua, '.implode(' dan ', $parts).'. Perubahan yang sama diterapkan ke gambar ketiga.';

        return self::question($random, 'analogi', [$first, $second, $third], $answer, $distractors, $explanation);
    }

    /**
     * Five figures where four share something the fifth lacks. Turns do not count, so the four differ only in their turn.
     *
     * @return array{type: string, prompt: list<array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>, options: array<string, array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>, answer: string, explanation: string}
     */
    private static function oddOneOut(Randomizer $random): array
    {
        return Chance::coinFlip($random) ? self::mirrorOddOneOut($random) : self::attributeOddOneOut($random);
    }

    /**
     * Four turns of an asymmetric figure and one mirror image, which no turn can produce.
     *
     * @return array{type: string, prompt: list<array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>, options: array<string, array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>, answer: string, explanation: string}
     */
    private static function mirrorOddOneOut(Randomizer $random): array
    {
        $shape = self::pick($random, self::ASYMMETRIC_SHAPES);
        $count = $random->getInt(1, 3);
        $fill = self::pick($random, self::FILLS);
        $figure = fn (int $rotation, bool $mirror): array => ['shape' => $shape, 'count' => $count, 'rotation' => $rotation, 'fill' => $fill, 'mirror' => $mirror];

        return self::question(
            $random,
            'beda',
            [],
            $figure(self::pick($random, self::rotations($shape)), true),
            array_map(fn (int $rotation): array => $figure($rotation, false), self::rotations($shape)),
            'Kelima gambar sama bentuk, jumlah, dan isiannya. Empat gambar hanya diputar, sedangkan satu gambar adalah bayangan cerminnya, yang tidak bisa didapat dengan memutar.',
        );
    }

    /**
     * One attribute sets the odd figure apart; at most one other splits three to two, so no figure stands out by a combination.
     *
     * @return array{type: string, prompt: list<array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>, options: array<string, array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>, answer: string, explanation: string}
     */
    private static function attributeOddOneOut(Randomizer $random): array
    {
        [$oddAttribute, $splitAttribute] = $random->shuffleArray(['shape', 'count', 'fill']);
        $isSplit = Chance::coinFlip($random);
        $values = [
            'shape' => array_slice($random->shuffleArray(self::SHAPES), 0, 2),
            'count' => array_slice($random->shuffleArray(range(1, 4)), 0, 2),
            'fill' => array_slice($random->shuffleArray(self::FILLS), 0, 2),
        ];
        $splitPattern = $isSplit ? $random->shuffleArray([0, 0, 0, 1, 1]) : array_fill(0, self::ODD_ONE_OUT_FIGURES, 0);
        $usedShapes = $oddAttribute === 'shape' || ($splitAttribute === 'shape' && $isSplit) ? $values['shape'] : [$values['shape'][0]];
        // All turns upright or all diagonal, so no figure looks different by its tilt alone.
        $turns = array_intersect($usedShapes, self::ASYMMETRIC_SHAPES) !== [] || Chance::coinFlip($random) ? self::UPRIGHT_TURNS : self::DIAGONAL_TURNS;
        $shuffledTurns = [...$random->shuffleArray($turns), self::pick($random, $turns)];
        $oddIndex = self::ODD_ONE_OUT_FIGURES - 1;

        $figures = array_map(function (int $index) use ($values, $oddAttribute, $splitAttribute, $splitPattern, $shuffledTurns, $oddIndex): array {
            $pick = fn (string $attribute): mixed => $values[$attribute][match ($attribute) {
                $oddAttribute => $index === $oddIndex ? 1 : 0,
                $splitAttribute => $splitPattern[$index],
                default => 0,
            }];

            return ['shape' => $pick('shape'), 'count' => $pick('count'), 'rotation' => $shuffledTurns[$index], 'fill' => $pick('fill'), 'mirror' => false];
        }, range(0, $oddIndex));

        $describe = fn (mixed $value): string => match ($oddAttribute) {
            'shape' => 'berbentuk '.self::SHAPE_NAMES[$value],
            'count' => "terdiri atas {$value} bangun",
            'fill' => "isiannya {$value}",
        };
        $explanation = 'Empat gambar '.$describe($values[$oddAttribute][0]).', hanya satu yang '.$describe($values[$oddAttribute][1]).'.';
        if ($isSplit) {
            $explanation .= ' '.['shape' => 'Bentuknya', 'count' => 'Jumlah bangunnya', 'fill' => 'Isiannya'][$splitAttribute].' terbagi tiga dan dua, jadi tidak menunjukkan satu gambar yang berbeda.';
        }

        return self::question($random, 'beda', [], $figures[$oddIndex], array_slice($figures, 0, $oddIndex), $explanation);
    }

    /**
     * Place the answer and four distinct distractors under random option keys.
     *
     * @param  list<array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>  $prompt
     * @param  array{shape: string, count: int, rotation: int, fill: string, mirror: bool}  $answer
     * @param  list<array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>  $candidates  In order of preference.
     * @return array{type: string, prompt: list<array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>, options: array<string, array{shape: string, count: int, rotation: int, fill: string, mirror: bool}>, answer: string, explanation: string}
     */
    private static function question(Randomizer $random, string $type, array $prompt, array $answer, array $candidates, string $explanation): array
    {
        $distractorCount = count(Question::OPTION_KEYS) - 1;
        $distractors = [];
        foreach ($candidates as $candidate) {
            if ($candidate !== $answer && ! in_array($candidate, $distractors, true) && count($distractors) < $distractorCount) {
                $distractors[] = $candidate;
            }
        }

        $options = $random->shuffleArray([$answer, ...$distractors]);

        return [
            'type' => $type,
            'prompt' => $prompt,
            'options' => array_combine(Question::OPTION_KEYS, $options),
            'answer' => Question::OPTION_KEYS[array_search($answer, $options, true)],
            'explanation' => $explanation,
        ];
    }

    /**
     * @param  array{shape: string, count: int, rotation: int, fill: string, mirror: bool}  $figure
     * @return array{shape: string, count: int, rotation: int, fill: string, mirror: bool}
     */
    private static function change(array $figure, int $rotation, int $count, int $fillSteps): array
    {
        return [
            'shape' => $figure['shape'],
            'count' => $figure['count'] + $count,
            'rotation' => (($figure['rotation'] + $rotation) % self::FULL_TURN + self::FULL_TURN) % self::FULL_TURN,
            'fill' => self::FILLS[(array_search($figure['fill'], self::FILLS, true) + $fillSteps) % count(self::FILLS)],
            'mirror' => $figure['mirror'],
        ];
    }

    /**
     * A count change for a distractor that still fits the layouts.
     */
    private static function oneMoreOrLess(int $count): int
    {
        return $count < FigureRenderer::MAX_COUNT ? 1 : -1;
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
     * The L and the flag are hard to read when tilted by 45°, so they only turn in quarter turns.
     *
     * @return list<int>
     */
    private static function rotationSteps(string $shape): array
    {
        $quarterTurns = [self::QUARTER_TURN, -self::QUARTER_TURN];

        return self::isAsymmetric($shape) ? $quarterTurns : [self::EIGHTH_TURN, -self::EIGHTH_TURN, ...$quarterTurns];
    }

    /**
     * @return list<int>
     */
    private static function rotations(string $shape): array
    {
        $step = self::isAsymmetric($shape) ? self::QUARTER_TURN : self::EIGHTH_TURN;

        return range(0, self::FULL_TURN - $step, $step);
    }

    private static function isAsymmetric(string $shape): bool
    {
        return in_array($shape, self::ASYMMETRIC_SHAPES, true);
    }

    /**
     * "90° searah jarum jam" for a positive turn, "berlawanan arah" for a negative one.
     */
    private static function turnText(int $degrees): string
    {
        return abs($degrees).'° '.($degrees > 0 ? 'searah' : 'berlawanan arah').' jarum jam';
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

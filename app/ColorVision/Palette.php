<?php

namespace App\ColorVision;

use InvalidArgumentException;
use Random\Randomizer;
use RuntimeException;

/**
 * Colours for pseudo-isochromatic plates.
 *
 * Test plates shift the figure colour away from the background along a single cone axis
 * (L for protan, M for deutan). Under the Viénot et al. (1999) dichromat model the two
 * colours then collapse into one, while normal vision still sees a clear difference.
 */
final class Palette
{
    /** Normal-vision OKLab distance between figure and background on test plates. */
    public const TEST_PLATE_DISTANCE = 0.12;

    /** Shades generated per side; dots pick one at random. */
    private const SHADES = 6;

    /**
     * Background bases in sRGB hex: olive and green families, then orange families.
     * Each must leave room inside the gamut for its confusion colour, or confusionBases() silently skips it.
     */
    private const GREENISH_BACKGROUNDS = ['#a3a86c', '#8fa35e', '#b0b67a', '#9aac70', '#a8b064', '#9db37a', '#a6ae5c', '#94a868', '#8c9c62'];

    private const ORANGISH_BACKGROUNDS = ['#d8a05e', '#cf9a68', '#dba872', '#d39456', '#e0ac6c', '#cc9360', '#d9a37c', '#d49c4e'];

    private const RGB_TO_LMS = [
        [17.8824, 43.5161, 4.11935],
        [3.45565, 27.1554, 3.86714],
        [0.0299566, 0.184309, 1.46709],
    ];

    private const LMS_TO_RGB = [
        [0.0809444479, -0.130504409, 0.116721066],
        [-0.0102485335, 0.0540193266, -0.113614708],
        [-0.000365296938, -0.00412161469, 0.693511405],
    ];

    /**
     * Figure and background shades for one plate.
     *
     * @return array{figure: list<string>, background: list<string>}
     */
    public static function forPlate(string $type, Randomizer $random): array
    {
        [$figure, $background] = match ($type) {
            'demo' => self::demoBases(),
            'protan' => self::confusionBases(0, $random),
            'deutan' => self::confusionBases(1, $random),
            default => throw new InvalidArgumentException("Unknown plate type [{$type}]."),
        };

        // Both sides share the same noise, so on average they differ only by their base colours.
        $variations = [];
        for ($index = 0; $index < self::SHADES; $index++) {
            $variations[] = [$random->getFloat(-0.06, 0.06), 1 + $random->getFloat(-0.12, 0.12)];
        }

        return [
            'figure' => self::shades($figure, $variations),
            'background' => self::shades($background, $variations),
        ];
    }

    /**
     * Simulate dichromat vision with the Viénot et al. (1999) model.
     *
     * @param  array{float, float, float}  $linearRgb
     * @return array{float, float, float}
     */
    public static function simulate(array $linearRgb, string $type): array
    {
        $lms = self::multiply(self::RGB_TO_LMS, $linearRgb);

        $lms = match ($type) {
            'protan' => [2.02344 * $lms[1] - 2.52581 * $lms[2], $lms[1], $lms[2]],
            'deutan' => [$lms[0], 0.494207 * $lms[0] + 1.24827 * $lms[2], $lms[2]],
            default => throw new InvalidArgumentException("Unknown deficiency [{$type}]."),
        };

        return self::multiply(self::LMS_TO_RGB, $lms);
    }

    /**
     * @return array{float, float, float}
     */
    public static function hexToLinear(string $hex): array
    {
        $channels = array_map(fn (string $pair): float => hexdec($pair) / 255, str_split(ltrim($hex, '#'), 2));

        return array_map(
            fn (float $c): float => $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4,
            $channels,
        );
    }

    /**
     * @param  array{float, float, float}  $linearRgb
     */
    public static function linearToHex(array $linearRgb): string
    {
        return '#'.implode('', array_map(function (float $c): string {
            $c = max(0.0, min(1.0, $c));
            $encoded = $c <= 0.0031308 ? 12.92 * $c : 1.055 * $c ** (1 / 2.4) - 0.055;

            return str_pad(dechex((int) round($encoded * 255)), 2, '0', STR_PAD_LEFT);
        }, $linearRgb));
    }

    /**
     * @param  array{float, float, float}  $linearRgb
     * @return array{float, float, float}
     */
    public static function toOklab(array $linearRgb): array
    {
        [$r, $g, $b] = $linearRgb;
        $l = (0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b) ** (1 / 3);
        $m = (0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b) ** (1 / 3);
        $s = (0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b) ** (1 / 3);

        return [
            0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s,
            1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s,
            0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s,
        ];
    }

    /**
     * @param  array{float, float, float}  $oklab
     * @return array{float, float, float}
     */
    public static function fromOklab(array $oklab): array
    {
        [$lightness, $a, $b] = $oklab;
        $l = ($lightness + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $m = ($lightness - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $s = ($lightness - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;

        return [
            4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
            -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
            -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
        ];
    }

    /**
     * Euclidean distance in OKLab between two linear-RGB colours.
     *
     * @param  array{float, float, float}  $first
     * @param  array{float, float, float}  $second
     */
    public static function distance(array $first, array $second): float
    {
        $a = self::toOklab($first);
        $b = self::toOklab($second);

        return sqrt(($a[0] - $b[0]) ** 2 + ($a[1] - $b[1]) ** 2 + ($a[2] - $b[2]) ** 2);
    }

    /**
     * Dark brown on a light grey-green: a lightness gap that every type of colour vision can read.
     *
     * @return array{array{float, float, float}, array{float, float, float}}
     */
    private static function demoBases(): array
    {
        return [self::hexToLinear('#8a4a2a'), self::hexToLinear('#c9cfae')];
    }

    /**
     * Background and a figure that differs from it only along one cone axis (0 = L, 1 = M).
     *
     * @return array{array{float, float, float}, array{float, float, float}}
     */
    private static function confusionBases(int $coneAxis, Randomizer $random): array
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $greenish = $random->getInt(0, 1) === 1;
            $choices = $greenish ? self::GREENISH_BACKGROUNDS : self::ORANGISH_BACKGROUNDS;
            $background = self::hexToLinear($choices[$random->getInt(0, count($choices) - 1)]);

            // A redder figure needs more L (protan) or less M (deutan); a greener one the opposite.
            $direction = ($coneAxis === 0) === $greenish ? 1.0 : -1.0;
            $figure = self::shiftAlongCone($background, $coneAxis, $direction);

            if ($figure !== null) {
                return [$figure, $background];
            }
        }

        throw new RuntimeException('No in-gamut confusion colour found.');
    }

    /**
     * Binary-search the cone shift that reaches the target normal-vision distance, or null when it leaves the gamut.
     *
     * @param  array{float, float, float}  $background
     * @return array{float, float, float}|null
     */
    private static function shiftAlongCone(array $background, int $coneAxis, float $direction): ?array
    {
        $lms = self::multiply(self::RGB_TO_LMS, $background);
        $shifted = function (float $amount) use ($lms, $coneAxis, $direction): array {
            $lms[$coneAxis] += $direction * $amount;

            return self::multiply(self::LMS_TO_RGB, $lms);
        };

        [$low, $high] = [0.0, 40.0];
        for ($step = 0; $step < 40; $step++) {
            $middle = ($low + $high) / 2;
            if (self::distance($shifted($middle), $background) < self::TEST_PLATE_DISTANCE) {
                $low = $middle;
            } else {
                $high = $middle;
            }
        }

        $figure = $shifted($high);
        $inGamut = min($figure) >= 0.0 && max($figure) <= 1.0;

        return $inGamut ? $figure : null;
    }

    /**
     * Shades around a base colour, so brightness alone cannot give the figure away.
     *
     * @param  array{float, float, float}  $base
     * @param  list<array{float, float}>  $variations  Lightness offset and chroma factor per shade.
     * @return list<string>
     */
    private static function shades(array $base, array $variations): array
    {
        [$lightness, $a, $b] = self::toOklab($base);

        return array_map(
            fn (array $variation): string => self::linearToHex(self::fromOklab([
                $lightness + $variation[0],
                $a * $variation[1],
                $b * $variation[1],
            ])),
            $variations,
        );
    }

    /**
     * @param  array<int, array{float, float, float}>  $matrix
     * @param  array{float, float, float}  $vector
     * @return array{float, float, float}
     */
    private static function multiply(array $matrix, array $vector): array
    {
        return array_map(
            fn (array $row): float => $row[0] * $vector[0] + $row[1] * $vector[1] + $row[2] * $vector[2],
            $matrix,
        );
    }
}

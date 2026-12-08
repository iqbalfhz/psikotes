<?php

namespace App\ColorVision;

use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Draws a dot plate as SVG. The same number, type and seed always give the same plate.
 */
final class PlateGenerator
{
    private const PLATE_SIZE = 400;

    private const CENTER = self::PLATE_SIZE / 2;

    /** The paper disc behind the dots. */
    private const PAPER_RADIUS = 196;

    private const PAPER_COLOUR = '#f1ede2';

    /** Dots stay inside this radius; the paper disc behind them is slightly larger. */
    private const DOT_AREA_RADIUS = 186.0;

    /** Dot radii with placement attempts, largest first so small dots fill the gaps. */
    private const DOT_SIZES = [[8.4, 160], [6.8, 400], [5.4, 1000], [4.3, 2400], [3.3, 5000], [2.6, 6000]];

    private const DOT_GAP = 1.2;

    private const GRID_CELL = 18.0;

    /** Glyph box in glyph units. */
    private const GLYPH_WIDTH = 6;

    private const GLYPH_HEIGHT = 10;

    /** Pixels per glyph unit. */
    private const GLYPH_SCALE = 19.0;

    private const GLYPH_SPACING = 1.6;

    /** Half the stroke width, in glyph units. */
    private const STROKE = 0.9;

    /** Straight pieces per ellipse in the glyphs 0 and 8. */
    private const ELLIPSE_SEGMENTS = 20;

    /**
     * Digit outlines as polylines in the glyph box (y grows downwards).
     *
     * @var array<string, list<list<array{float, float}>>>
     */
    private const GLYPHS = [
        '1' => [[[1.6, 2.4], [3.4, 0.8], [3.4, 9.3]]],
        '2' => [[[0.8, 2.7], [1.5, 1.3], [3.0, 0.7], [4.5, 1.2], [5.2, 2.5], [4.9, 3.9], [3.6, 5.6], [0.8, 9.3], [5.4, 9.3]]],
        '3' => [
            [[0.9, 1.7], [2.3, 0.8], [4.0, 0.8], [5.0, 1.9], [4.9, 3.4], [3.8, 4.5], [2.4, 4.8]],
            [[3.8, 4.5], [5.0, 5.6], [5.3, 7.3], [4.5, 8.8], [2.8, 9.4], [0.8, 8.6]],
        ],
        '4' => [[[4.1, 9.4], [4.1, 0.8], [0.6, 6.7], [5.6, 6.7]]],
        '5' => [[[5.1, 0.9], [1.4, 0.9], [1.0, 4.4], [2.8, 3.9], [4.5, 4.4], [5.3, 6.2], [4.9, 8.3], [3.2, 9.4], [0.9, 8.8]]],
        '6' => [[[4.8, 1.2], [3.2, 0.7], [1.6, 1.7], [0.8, 4.2], [0.8, 7.2], [2.0, 9.1], [3.8, 9.4], [5.1, 8.1], [5.3, 6.3], [4.3, 4.9], [2.6, 4.7], [1.0, 5.8]]],
        '7' => [[[0.6, 0.9], [5.4, 0.9], [2.5, 9.4]]],
        '9' => [[[1.2, 8.8], [2.8, 9.3], [4.4, 8.3], [5.2, 5.8], [5.2, 2.8], [4.0, 0.9], [2.2, 0.7], [0.9, 1.9], [0.8, 3.7], [1.8, 5.1], [3.4, 5.3], [5.0, 4.2]]],
    ];

    /**
     * The plate as an SVG string without any text, safe to print unescaped.
     */
    public static function render(string $number, string $type, int $seed): string
    {
        $circles = array_map(
            fn (array $dot): string => sprintf('<circle cx="%.0f" cy="%.0f" r="%.1f" fill="%s"/>', $dot['x'], $dot['y'], $dot['r'], $dot['color']),
            self::dots($number, $type, $seed),
        );

        $size = self::PLATE_SIZE;
        $center = self::CENTER;

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$size} {$size}\" aria-hidden=\"true\" focusable=\"false\">"
            .'<circle cx="'.$center.'" cy="'.$center.'" r="'.self::PAPER_RADIUS.'" fill="'.self::PAPER_COLOUR.'"/>'
            .implode('', $circles)
            .'</svg>';
    }

    /**
     * Every dot of the plate with its colour and whether it belongs to the number.
     *
     * @return list<array{x: float, y: float, r: float, color: string, figure: bool}>
     */
    public static function dots(string $number, string $type, int $seed): array
    {
        $random = new Randomizer(new Xoshiro256StarStar($seed));
        $palette = Palette::forPlate($type, $random);
        $segments = self::segments($number);

        return array_map(function (array $dot) use ($palette, $segments, $random): array {
            $isFigure = self::isOnStroke($dot['x'], $dot['y'], $segments);
            $shades = $isFigure ? $palette['figure'] : $palette['background'];

            return $dot + [
                'color' => $shades[$random->getInt(0, count($shades) - 1)],
                'figure' => $isFigure,
            ];
        }, self::scatter($random));
    }

    /**
     * Non-overlapping dots spread over the plate, using a spatial grid to keep the checks cheap.
     *
     * @return list<array{x: float, y: float, r: float}>
     */
    private static function scatter(Randomizer $random): array
    {
        $dots = [];
        $grid = [];
        $min = self::CENTER - self::DOT_AREA_RADIUS;
        $max = self::CENTER + self::DOT_AREA_RADIUS;

        foreach (self::DOT_SIZES as [$radius, $attempts]) {
            for ($attempt = 0; $attempt < $attempts; $attempt++) {
                $x = $random->getFloat($min, $max);
                $y = $random->getFloat($min, $max);

                if (hypot($x - self::CENTER, $y - self::CENTER) + $radius > self::DOT_AREA_RADIUS) {
                    continue;
                }

                $cellX = (int) floor($x / self::GRID_CELL);
                $cellY = (int) floor($y / self::GRID_CELL);
                if (self::overlapsNeighbour($x, $y, $radius, $cellX, $cellY, $grid, $dots)) {
                    continue;
                }

                $grid[$cellX][$cellY][] = count($dots);
                $dots[] = ['x' => $x, 'y' => $y, 'r' => $radius];
            }
        }

        return $dots;
    }

    /**
     * @param  array<int, array<int, list<int>>>  $grid
     * @param  list<array{x: float, y: float, r: float}>  $dots
     */
    private static function overlapsNeighbour(float $x, float $y, float $radius, int $cellX, int $cellY, array $grid, array $dots): bool
    {
        for ($columnOffset = -1; $columnOffset <= 1; $columnOffset++) {
            for ($rowOffset = -1; $rowOffset <= 1; $rowOffset++) {
                foreach ($grid[$cellX + $columnOffset][$cellY + $rowOffset] ?? [] as $index) {
                    $other = $dots[$index];
                    if (hypot($x - $other['x'], $y - $other['y']) < $radius + $other['r'] + self::DOT_GAP) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Line segments of the number in plate pixels, centred on the plate.
     *
     * @return list<array{float, float, float, float}>
     */
    private static function segments(string $number): array
    {
        $digits = str_split($number);
        $width = count($digits) * self::GLYPH_WIDTH + (count($digits) - 1) * self::GLYPH_SPACING;
        $originX = self::CENTER - $width * self::GLYPH_SCALE / 2;
        $originY = self::CENTER - self::GLYPH_HEIGHT * self::GLYPH_SCALE / 2;
        $segments = [];

        foreach ($digits as $position => $digit) {
            $offsetX = $originX + $position * (self::GLYPH_WIDTH + self::GLYPH_SPACING) * self::GLYPH_SCALE;

            foreach (self::glyph($digit) as $polyline) {
                for ($index = 1; $index < count($polyline); $index++) {
                    [$x1, $y1] = $polyline[$index - 1];
                    [$x2, $y2] = $polyline[$index];
                    $segments[] = [
                        $offsetX + $x1 * self::GLYPH_SCALE, $originY + $y1 * self::GLYPH_SCALE,
                        $offsetX + $x2 * self::GLYPH_SCALE, $originY + $y2 * self::GLYPH_SCALE,
                    ];
                }
            }
        }

        return $segments;
    }

    /**
     * Polylines of one digit; 0 and 8 are built from ellipses.
     *
     * @return list<list<array{float, float}>>
     */
    private static function glyph(string $digit): array
    {
        return match ($digit) {
            '0' => [self::ellipse(3.0, 5.0, 2.5, 4.2)],
            '8' => [self::ellipse(3.0, 2.75, 2.0, 1.95), self::ellipse(3.0, 7.05, 2.35, 2.3)],
            default => self::GLYPHS[$digit],
        };
    }

    /**
     * @return list<array{float, float}>
     */
    private static function ellipse(float $centerX, float $centerY, float $radiusX, float $radiusY): array
    {
        return array_map(
            fn (int $step): array => [$centerX + $radiusX * cos($step * 2 * M_PI / self::ELLIPSE_SEGMENTS), $centerY + $radiusY * sin($step * 2 * M_PI / self::ELLIPSE_SEGMENTS)],
            range(0, self::ELLIPSE_SEGMENTS),
        );
    }

    /**
     * @param  list<array{float, float, float, float}>  $segments
     */
    private static function isOnStroke(float $x, float $y, array $segments): bool
    {
        $limit = self::STROKE * self::GLYPH_SCALE;

        foreach ($segments as [$x1, $y1, $x2, $y2]) {
            $lengthSquared = ($x2 - $x1) ** 2 + ($y2 - $y1) ** 2;
            $alongSegment = $lengthSquared > 0 ? max(0, min(1, (($x - $x1) * ($x2 - $x1) + ($y - $y1) * ($y2 - $y1)) / $lengthSquared)) : 0;

            if (hypot($x - ($x1 + $alongSegment * ($x2 - $x1)), $y - ($y1 + $alongSegment * ($y2 - $y1))) <= $limit) {
                return true;
            }
        }

        return false;
    }
}

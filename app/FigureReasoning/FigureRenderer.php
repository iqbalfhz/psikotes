<?php

namespace App\FigureReasoning;

/**
 * Draws one figure (a shape repeated 1–5 times, rotated and filled) as an SVG without any text.
 */
final class FigureRenderer
{
    /**
     * Shape outlines in a unit box around (0, 0), pointing up; none of them looks the same after rotation.
     * Only el and bendera look different when mirrored.
     *
     * @var array<string, list<array{float, float}>>
     */
    private const SHAPES = [
        'panah' => [[0, -1], [0.7, -0.15], [0.27, -0.15], [0.27, 1], [-0.27, 1], [-0.27, -0.15], [-0.7, -0.15]],
        'segitiga' => [[0, -1], [0.6, 0.9], [-0.6, 0.9]],
        'el' => [[-0.6, -1], [0.0, -1], [0.0, 0.45], [0.7, 0.45], [0.7, 1], [-0.6, 1]],
        'bendera' => [[-0.55, 1], [-0.55, -1], [0.65, -0.55], [-0.25, -0.1], [-0.25, 1]],
        'setengah-lingkaran' => [
            [1, 0.45], [0.97, 0.19], [0.87, -0.05], [0.71, -0.26], [0.5, -0.42], [0.26, -0.52], [0, -0.55],
            [-0.26, -0.52], [-0.5, -0.42], [-0.71, -0.26], [-0.87, -0.05], [-0.97, 0.19], [-1, 0.45],
        ],
    ];

    /**
     * Copy positions and size per count, laid out like the faces of a die.
     *
     * @var array<int, array{float, list<array{float, float}>}>
     */
    private const LAYOUTS = [
        1 => [30, [[50, 50]]],
        2 => [17, [[29, 50], [71, 50]]],
        3 => [13, [[27, 27], [50, 50], [73, 73]]],
        4 => [13, [[29, 29], [71, 29], [29, 71], [71, 71]]],
        5 => [11, [[26, 26], [74, 26], [50, 50], [26, 74], [74, 74]]],
    ];

    /**
     * @param  array{shape: string, count: int, rotation: int, fill: string, mirror: bool}  $figure
     * @param  string  $id  Unique on the page; keeps the hatch pattern id unique.
     */
    public static function svg(array $figure, string $id): string
    {
        [$size, $positions] = self::LAYOUTS[$figure['count']];
        $patternId = "arsir-{$id}";
        $fill = match ($figure['fill']) {
            'penuh' => 'currentColor',
            'arsir' => "url(#{$patternId})",
            default => 'none',
        };

        $polygons = array_map(
            fn (array $center): string => sprintf(
                '<polygon points="%s" fill="%s" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>',
                self::points($figure['shape'], $figure['rotation'], $figure['mirror'], $size, $center),
                $fill,
            ),
            $positions,
        );

        $defs = $figure['fill'] === 'arsir'
            ? "<defs><pattern id=\"{$patternId}\" width=\"4\" height=\"4\" patternUnits=\"userSpaceOnUse\" patternTransform=\"rotate(45)\"><line x1=\"0\" y1=\"0\" x2=\"0\" y2=\"4\" stroke=\"currentColor\" stroke-width=\"1.6\"/></pattern></defs>"
            : '';

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" aria-hidden="true" focusable="false">'
            .$defs.implode('', $polygons).'</svg>';
    }

    /**
     * Polygon points mirrored left to right if asked, then rotated clockwise, scaled and moved in PHP rather than
     * with an SVG transform, so the hatch pattern keeps the same line width at every size.
     *
     * @param  array{float, float}  $center
     */
    private static function points(string $shape, int $rotation, bool $mirror, float $size, array $center): string
    {
        $angle = deg2rad($rotation);

        return implode(' ', array_map(
            fn (array $point): string => sprintf(
                '%.2f,%.2f',
                $center[0] + $size * (($mirror ? -$point[0] : $point[0]) * cos($angle) - $point[1] * sin($angle)),
                $center[1] + $size * (($mirror ? -$point[0] : $point[0]) * sin($angle) + $point[1] * cos($angle)),
            ),
            self::SHAPES[$shape],
        ));
    }
}

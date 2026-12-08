<?php

namespace App\Support;

use Random\Randomizer;

/**
 * Random choices used by the seeded question generators; each call draws exactly one number.
 */
final class Chance
{
    public static function coinFlip(Randomizer $random): bool
    {
        return $random->getInt(0, 1) === 0;
    }

    public static function oneIn(Randomizer $random, int $times): bool
    {
        return $random->getInt(1, $times) === 1;
    }

    /**
     * 1 or −1, each half of the time.
     */
    public static function sign(Randomizer $random): int
    {
        return self::coinFlip($random) ? 1 : -1;
    }
}

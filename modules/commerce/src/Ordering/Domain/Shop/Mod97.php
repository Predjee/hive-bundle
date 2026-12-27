<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Shop;

/**
 * ISO 7064 MOD 97-10 over letters and digits, letters counting as 10 to 35.
 *
 * @internal
 */
final readonly class Mod97
{
    public static function of(string $alphanumeric): int
    {
        $digits = '';
        foreach (str_split($alphanumeric) as $character) {
            $digits .= ctype_digit($character) ? $character : (string) (\ord($character) - 55);
        }

        // Piecewise, because the number is far larger than an integer.
        $remainder = 0;
        foreach (str_split($digits, 7) as $chunk) {
            $remainder = (int) ($remainder . $chunk) % 97;
        }

        return $remainder;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain;

/**
 * A whole number out of something entered. PHP warns when a number does not fit in an integer, and a warning is an error page
 * in development; here it is no number.
 *
 * @api
 */
final class WholeNumber
{
    private function __construct()
    {
    }

    /**
     * Without what comes after the comma.
     */
    public static function of(mixed $entered): ?int
    {
        if (\is_int($entered)) {
            return $entered;
        }

        return is_numeric($entered) ? self::rounded((float) $entered < 0 ? ceil((float) $entered) : floor((float) $entered)) : null;
    }

    public static function rounded(float $number): ?int
    {
        // The highest integer has no float of its own; the one above it does not fit.
        return $number > -\PHP_INT_MAX && $number < \PHP_INT_MAX ? (int) round($number) : null;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Calculation;

/**
 * What a formula can do. The browser has the same in `calculation.js`; a shared list of examples keeps both equal.
 *
 * @internal
 */
final class Arithmetic
{
    /**
     * The functions an editor can write, with the largest number of values each takes.
     */
    public const array FUNCTIONS = [
        'round' => 1,
        'up' => 1,
        'down' => 1,
        'min' => 20,
        'max' => 20,
    ];

    private function __construct()
    {
    }

    /**
     * Null when one of the values has no answer.
     *
     * @param list<float|null> $values
     */
    public static function apply(string $do, array $values): ?float
    {
        if ($values === [] || \in_array(null, $values, true)) {
            return null;
        }
        $first = $values[0];
        $second = $values[1] ?? 0.0;

        return match ($do) {
            '+' => $first + $second,
            '-' => $first - $second,
            '*' => $first * $second,
            '/' => $second === 0.0 ? null : $first / $second,
            'neg' => -$first,
            default => self::call($do, $values),
        };
    }

    /**
     * Half goes away from zero, as people do it.
     */
    public static function round(float $value, int $decimals): float
    {
        // Adding zero turns "-0" into "0".
        return round($value, $decimals) + 0.0;
    }

    /**
     * @param non-empty-list<float|null> $values
     */
    private static function call(string $name, array $values): ?float
    {
        return match ($name) {
            'round' => self::round((float) $values[0], 0),
            // What is only not whole because of how a computer counts is not another pack.
            'up' => ceil(self::round((float) $values[0], 9)),
            'down' => floor(self::round((float) $values[0], 9)),
            'min' => min($values),
            'max' => max($values),
            default => null,
        };
    }
}

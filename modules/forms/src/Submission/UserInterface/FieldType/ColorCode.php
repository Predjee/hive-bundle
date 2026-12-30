<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType;

/**
 * A colour as `#c77700`, however it was typed.
 *
 * @internal
 */
final class ColorCode
{
    public const string PATTERN = '/^#[0-9a-f]{6}$/D';

    private function __construct()
    {
    }

    /**
     * What is no colour stays as it was typed, for the visitor to correct.
     */
    public static function tidy(string $typed): string
    {
        $code = strtolower(ltrim(trim($typed), '#'));

        return match (preg_match('/^(?:[0-9a-f]{3}|[0-9a-f]{6})$/D', $code) === 1 ? \strlen($code) : 0) {
            3 => '#' . $code[0] . $code[0] . $code[1] . $code[1] . $code[2] . $code[2],
            6 => '#' . $code,
            default => trim($typed),
        };
    }

    public static function isOne(string $code): bool
    {
        return preg_match(self::PATTERN, $code) === 1;
    }
}

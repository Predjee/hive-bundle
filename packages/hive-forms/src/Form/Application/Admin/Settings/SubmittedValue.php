<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Settings;

/**
 * A value the admin sent back, compared with the stored one. Key order and number forms (`10` or `10.0`) do not
 * survive the browser reliably, so both are compared in one canonical form.
 *
 * @internal
 */
final class SubmittedValue
{
    private function __construct()
    {
    }

    public static function equals(mixed $submitted, mixed $stored): bool
    {
        return self::canonical($submitted) === self::canonical($stored);
    }

    private static function canonical(mixed $value): string
    {
        return json_encode(self::sortKeys($value), \JSON_THROW_ON_ERROR);
    }

    private static function sortKeys(mixed $value): mixed
    {
        if (! \is_array($value)) {
            return $value;
        }

        $value = array_map(self::sortKeys(...), $value);
        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}

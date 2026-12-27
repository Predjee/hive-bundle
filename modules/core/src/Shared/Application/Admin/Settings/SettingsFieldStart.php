<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Settings;

/**
 * Which value a field can start with, as Sulu and the server take it.
 *
 * @internal
 */
final class SettingsFieldStart
{
    private const array EMPTY = ['text_line', 'text_area', 'text_editor', 'email', 'date', 'datetime'];

    private function __construct()
    {
    }

    public static function check(string $name, string $type, string|int|bool $value): void
    {
        if (\in_array($type, self::EMPTY, true)) {
            throw new \LogicException(\sprintf('The field "%s" of type "%s" cannot start with a value.', $name, $type));
        }
        if (($type === 'checkbox') !== \is_bool($value)) {
            throw new \LogicException(\sprintf('The field "%s" of type "%s" cannot start with %s: only a switch is on or off.', $name, $type, var_export($value, true)));
        }
    }
}

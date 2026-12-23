<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

/**
 * The Sulu form properties the shipped types build their settings from.
 *
 * @internal
 */
final class SettingsProperties
{
    private function __construct()
    {
    }

    /**
     * @return array<string, mixed>
     */
    public static function number(string $name, string $title): array
    {
        return self::property($name, 'number', $title);
    }

    /**
     * @return array<string, mixed>
     */
    public static function text(string $name, string $title): array
    {
        return self::property($name, 'text_line', $title);
    }

    /**
     * @return array<string, mixed>
     */
    public static function date(string $name, string $title): array
    {
        return self::property($name, 'date', $title);
    }

    /**
     * @return array<string, mixed>
     */
    public static function toggle(string $name, string $title): array
    {
        return self::property($name, 'checkbox', $title) + [
            'options' => [
                'type' => [
                    'name' => 'type',
                    'value' => 'toggler',
                ],
            ],
        ];
    }

    /**
     * @param array<string, string> $choices value => translation key
     *
     * @return array<string, mixed>
     */
    public static function select(string $name, string $title, array $choices): array
    {
        $values = [];
        foreach ($choices as $value => $label) {
            $values[] = [
                'name' => $value,
                'title' => $label,
            ];
        }

        return self::property($name, 'single_select', $title) + [
            'options' => [
                'values' => [
                    'name' => 'values',
                    'type' => 'collection',
                    'value' => $values,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function property(string $name, string $type, string $title): array
    {
        return [
            'name' => $name,
            'type' => $type,
            'meta' => [
                'title' => $title,
            ],
            'colspan' => 6,
        ];
    }
}

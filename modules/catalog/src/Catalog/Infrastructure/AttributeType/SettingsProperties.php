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
    public static function toggle(string $name, string $title, ?string $help = null): array
    {
        return self::property($name, 'checkbox', $title, $help) + [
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
     * Several choices that change while the site runs, from a public service with `getValues()`.
     *
     * @param class-string $provider
     *
     * @return array<string, mixed>
     */
    public static function choicesFrom(string $name, string $title, string $provider, ?string $help = null): array
    {
        return self::property($name, 'select', $title, $help) + [
            'choices_from' => $provider,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function property(string $name, string $type, string $title, ?string $help = null): array
    {
        return [
            'name' => $name,
            'type' => $type,
            'meta' => array_filter([
                'title' => $title,
                'info_text' => $help,
            ]),
            'colspan' => 6,
        ];
    }
}

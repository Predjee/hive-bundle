<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Settings;

/**
 * The collection options Sulu's form metadata expects: entries with a name, a value and a title.
 *
 * @internal
 */
final class SettingsFieldCollections
{
    private function __construct()
    {
    }

    /**
     * @param array<string|int, string|null> $entries entry name => value
     */
    public static function params(string $name, array $entries): SettingsFieldOption
    {
        return SettingsFieldOption::collection($name, self::entries($entries, static fn (string|int $entryName, ?string $value): array => [$value, null]));
    }

    /**
     * @param array<string|int, string> $choices stored value => label translation key
     */
    public static function choices(array $choices): SettingsFieldOption
    {
        return SettingsFieldOption::collection('values', self::entries($choices, static fn (string|int $value, string $label): array => [null, $label]));
    }

    /**
     * Each card's explanation (title) and icon (value).
     *
     * @param array<string|int, SettingsChoiceCard> $cards stored value => card
     */
    public static function cards(array $cards): SettingsFieldOption
    {
        return SettingsFieldOption::collection('cards', self::entries($cards, static fn (string|int $value, SettingsChoiceCard $card): array => [$card->icon, $card->help]));
    }

    /**
     * @template T
     *
     * @param array<string|int, T>                                       $items
     * @param \Closure(string|int, T): array{0: string|null, 1: string|null} $valueAndTitle
     *
     * @return list<array{name: string|int, value: string|null, title: string|null}>
     */
    private static function entries(array $items, \Closure $valueAndTitle): array
    {
        $entries = [];
        foreach ($items as $name => $item) {
            [$value, $title] = $valueAndTitle($name, $item);
            $entries[] = [
                'name' => $name,
                'value' => $value,
                'title' => $title,
            ];
        }

        return $entries;
    }
}

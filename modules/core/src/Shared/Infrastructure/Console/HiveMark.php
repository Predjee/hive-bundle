<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Console;

/**
 * The mark of Hive in a terminal: the amber part in the middle, and the two others in the colour of the text, so they are light on a dark
 * terminal and dark on a light one, as the mark itself. Four dots to a character make the circle round.
 *
 * @internal
 */
final class HiveMark
{
    /**
     * What is left of the amber part, the amber part, and what is right of it.
     */
    private const array LINES = [
        ['  ', '▄▟████▙▄', '  '],
        ['▗▄', '▝▜████▛▘', '▄▖'],
        ['███▄', '▝▜▛▘', '▄███'],
        ['█████▖', '', '▗█████'],
        ['▝████▌', '', '▐████▘'],
        ['  ▀▜█▌', '', '▐█▛▀  '],
    ];

    private function __construct()
    {
    }

    /**
     * @return list<string> twelve characters wide each
     */
    public static function lines(string $amber): array
    {
        return array_map(
            static fn (array $line): string => $line[0] . ($line[1] === '' ? '' : \sprintf('<fg=%s>%s</>', $amber, $line[1])) . $line[2],
            self::LINES,
        );
    }
}

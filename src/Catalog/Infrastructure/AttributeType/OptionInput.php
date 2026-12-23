<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;

/**
 * Chosen options and referenced items arrive as ids.
 *
 * @internal
 */
final class OptionInput
{
    private function __construct()
    {
    }

    /**
     * @throws InvalidAttributeInput
     */
    public static function id(mixed $input): string
    {
        if ((! \is_string($input) && ! \is_int($input)) || preg_match('/^[A-Za-z0-9-]{1,36}$/D', (string) $input) !== 1) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.invalid_choice');
        }

        return (string) $input;
    }

    /**
     * @return list<string> without repeats, in order
     *
     * @throws InvalidAttributeInput
     */
    public static function ids(mixed $input, ?int $max): array
    {
        if ($input === null || $input === '') {
            return [];
        }
        if (! \is_array($input)) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.invalid_choice');
        }
        $ids = array_values(array_unique(array_map(self::id(...), array_values($input))));
        if ($max !== null && \count($ids) > $max) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.too_many_values', [
                '{max}' => $max,
            ]);
        }

        return $ids;
    }

    /**
     * @return list<array{string, string}> kind and id of each `kind:id`, without repeats, in order
     *
     * @throws InvalidAttributeInput
     */
    public static function references(mixed $input, ?int $max): array
    {
        if ($input === null || $input === '') {
            return [];
        }
        if (! \is_array($input)) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.invalid_reference');
        }
        $references = [];
        foreach ($input as $item) {
            $references[(string) json_encode($item)] = self::reference($item);
        }
        if ($max !== null && \count($references) > $max) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.too_many_values', [
                '{max}' => $max,
            ]);
        }

        return array_values($references);
    }

    /**
     * @return array{string, string}
     *
     * @throws InvalidAttributeInput
     */
    private static function reference(mixed $item): array
    {
        if (! \is_string($item) || preg_match('/^(product|variant):([0-9a-f-]{36})$/D', $item, $match) !== 1) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.invalid_reference');
        }

        return [$match[1], $match[2]];
    }
}

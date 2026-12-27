<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Items;

/**
 * Without a catalogue.
 *
 * @internal
 */
final readonly class NoItems implements ItemsInterface
{
    #[\Override]
    public function of(array $itemIds, string $locale): array
    {
        return [];
    }

    #[\Override]
    public function partsOf(array $itemIds): array
    {
        return [];
    }

    #[\Override]
    public function gone(array $productIds): array
    {
        return [];
    }

    #[\Override]
    public function withNumbers(array $articleNumbers): array
    {
        return [];
    }
}

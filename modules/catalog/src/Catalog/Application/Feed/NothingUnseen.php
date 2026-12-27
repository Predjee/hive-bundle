<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Feed;

/**
 * For a catalogue nothing is sold from.
 *
 * @internal
 */
final readonly class NothingUnseen implements UnseenSalesInterface
{
    #[\Override]
    public function unitsUnknownTo(string $source, array $articleNumbers, \DateTimeImmutable $at): array
    {
        return [];
    }
}

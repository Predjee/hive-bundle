<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Symfony;

use Yiggle\Hive\Catalog\Application\Channel\SalesChannelsInterface;

/**
 * One website, so nothing to choose.
 *
 * @internal
 */
final readonly class NoSalesChannels implements SalesChannelsInterface
{
    #[\Override]
    public function all(): array
    {
        return [];
    }

    #[\Override]
    public function current(): ?string
    {
        return null;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Customer;

/**
 * Without an account every list belongs to a browser.
 *
 * @internal
 */
final readonly class NoKnownBuyer implements KnownBuyerInterface
{
    #[\Override]
    public function ids(): array
    {
        return [];
    }
}

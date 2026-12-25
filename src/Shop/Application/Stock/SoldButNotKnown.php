<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock;

use Yiggle\Hive\Catalog\Application\Feed\UnseenSalesInterface;
use Yiggle\Hive\Ordering\Application\Connection\OrdersElsewhereInterface;

/**
 * @internal
 */
final readonly class SoldButNotKnown implements UnseenSalesInterface
{
    public function __construct(
        private OrdersElsewhereInterface $orders,
    ) {
    }

    #[\Override]
    public function unitsUnknownTo(string $source, array $articleNumbers, \DateTimeImmutable $at): array
    {
        return $this->orders->unitsUnknownTo($source, $articleNumbers, $at);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Sale;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\Website\OfferChangesInterface;
use Yiggle\Hive\Shop\Domain\Repository\SaleRepositoryInterface;

/**
 * Tells lists, search and cached pages that a sale began or ended. The cart and the checkout need no telling: they read
 * the price of the moment.
 *
 * @internal
 */
final readonly class SaleTurns
{
    public function __construct(
        private SaleRepositoryInterface $sales,
        private OfferChangesInterface $offers,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return int how many sales began or ended
     */
    public function run(): int
    {
        $now = $this->clock->now();
        $turned = $this->sales->turned($now);
        foreach ($turned as $sale) {
            $this->offers->changed($sale->getProductId());
        }
        $this->sales->show($turned, $now);

        return \count($turned);
    }
}

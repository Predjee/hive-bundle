<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock;

use Yiggle\Hive\Catalog\Application\Feed\UnseenSalesInterface;
use Yiggle\Hive\Catalog\Application\Set\SetPartsInterface;
use Yiggle\Hive\Ordering\Application\Connection\OrdersElsewhereInterface;

/**
 * @internal
 */
final readonly class SoldButNotKnown implements UnseenSalesInterface
{
    public function __construct(
        private OrdersElsewhereInterface $orders,
        private SetPartsInterface $sets,
    ) {
    }

    #[\Override]
    public function unitsUnknownTo(string $source, array $articleNumbers, \DateTimeImmutable $at): array
    {
        $holding = $this->sets->holding($articleNumbers);
        $sets = array_map(strval(...), array_keys(array_replace([], ...array_values($holding))));
        $units = $this->orders->unitsUnknownTo($source, array_values(array_unique([...$articleNumbers, ...$sets])), $at);
        foreach ($holding as $number => $inSets) {
            foreach (array_intersect_key($inSets, $units) as $set => $each) {
                $units[$number] = ($units[$number] ?? 0) + $each * $units[$set];
            }
        }

        return array_intersect_key($units, array_flip($articleNumbers));
    }
}

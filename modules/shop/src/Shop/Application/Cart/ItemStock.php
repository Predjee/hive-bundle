<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Shop\Application\Stock\LaterDelivery;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;

/**
 * How many of each item can be ordered now, and what is delivered later because fewer are there.
 *
 * @internal
 */
final readonly class ItemStock
{
    public function __construct(
        private ShopAvailability $availability,
        private LaterDelivery $later,
    ) {
    }

    /**
     * @param array<string, string> $items    product id by item id
     * @param string|null           $ownOrder the submission of the cart's earlier order
     *
     * @return array{left: array<string, int>, later: array<string, LaterUnits>} by item; one that is delivered later has no limit
     */
    public function of(array $items, ?string $ownOrder): array
    {
        $left = $this->availability->leftOf(array_map(strval(...), array_keys($items)), $ownOrder);
        $later = [];
        foreach ($this->later->days(array_intersect_key($items, $left)) as $itemId => $days) {
            $later[$itemId] = new LaterUnits($left[$itemId], $days);
        }

        return [
            'left' => array_diff_key($left, $later),
            'later' => $later,
        ];
    }
}

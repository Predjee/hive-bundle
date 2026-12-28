<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Order;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * Units of what an order holds, as people read them.
 *
 * @api
 */
final readonly class ItemsByName
{
    /**
     * @param array<string, int> $units by item reference
     */
    public static function of(OrderInterface $order, array $units): string
    {
        $names = [];
        foreach ($order->getLines() as $line) {
            $reference = $line->getItemReference() ?? '';
            if (isset($units[$reference])) {
                $names[$reference] = $units[$reference] . ' × ' . $line->getLabel();
            }
        }

        return implode(', ', $names);
    }
}

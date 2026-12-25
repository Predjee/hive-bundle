<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Order;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;

/**
 * The orders of the shop: those of a checkout, and those of another form with goods in them.
 *
 * @internal
 */
interface OrderListQueryInterface
{
    /**
     * What there is to do oldest first, everything else newest first.
     *
     * @param list<string> $deniedForms forms whose submissions the editor may not see
     *
     * @return list<array{order: OrderInterface, fulfilment: Fulfilment|null}>
     */
    public function page(OrderListView $view, string $search, array $deniedForms, int $page, int $limit): array;

    /**
     * @param list<string> $deniedForms
     */
    public function count(OrderListView $view, string $search, array $deniedForms): int;
}

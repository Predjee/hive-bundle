<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Stock;

/**
 * Knows more about some items, such as the places left for a ticket, and leaves the rest to the stock below it.
 *
 * @api
 */
interface StockOnTopInterface extends StockInterface
{
    public function below(): StockInterface;
}

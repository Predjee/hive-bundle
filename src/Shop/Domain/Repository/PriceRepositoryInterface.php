<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shop\Domain\Model\Price;
use Yiggle\Hive\Shop\Domain\PriceHistory;

/**
 * @internal
 */
interface PriceRepositoryInterface
{
    /**
     * With the prices added in this request.
     */
    public function history(string $productId, string $currency): PriceHistory;

    public function add(Price $price): void;
}

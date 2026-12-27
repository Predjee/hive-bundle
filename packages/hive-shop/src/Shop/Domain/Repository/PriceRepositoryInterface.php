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

    /**
     * @param list<string> $productIds
     *
     * @return array<string, PriceHistory> by product id, for every id asked, in one query
     */
    public function histories(array $productIds, string $currency): array;

    /**
     * Whether any product ever got one.
     */
    public function hasAny(): bool;

    public function add(Price $price): void;
}

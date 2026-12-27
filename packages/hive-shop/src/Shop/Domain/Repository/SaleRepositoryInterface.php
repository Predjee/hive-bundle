<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shop\Domain\Model\Sale;

/**
 * @internal
 */
interface SaleRepositoryInterface
{
    /**
     * With those added in this request.
     *
     * @param list<string> $productIds
     *
     * @return array<string, list<Sale>> by product id, for every id asked, oldest first
     */
    public function ofProducts(array $productIds, string $currency): array;

    /**
     * Those that began or ended without lists, search and cached pages knowing.
     *
     * @return list<Sale>
     */
    public function turned(\DateTimeImmutable $now): array;

    /**
     * Stores at once that everybody knows of them.
     *
     * @param list<Sale> $sales
     */
    public function show(array $sales, \DateTimeImmutable $at): void;

    public function add(Sale $sale): void;

    public function remove(Sale $sale): void;
}

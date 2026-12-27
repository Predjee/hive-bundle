<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin;

use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountCodeSeries;

/**
 * @internal The admin list of discounts: single codes and code series together, newest first. The codes of a series
 *           never appear on their own; a search for one of them finds its series.
 */
interface DiscountListQueryInterface
{
    /**
     * The page within the criteria, and how many discounts within the search stand where.
     *
     * @return array{items: list<DiscountCode|DiscountCodeSeries>, total: int, standings: array<string, int>}
     */
    public function findPage(int $page, int $limit, DiscountListCriteria $criteria): array;

    public function find(string $uuid): DiscountCode|DiscountCodeSeries|null;
}

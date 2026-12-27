<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Search\CatalogPaging;

/**
 * The pages of a product list.
 *
 * @internal
 */
final readonly class ListPages
{
    public const int MAX_PAGE = 500;

    public function __construct(
        #[Autowire(param: 'yiggle_hive.catalog.page_size')]
        private int $size,
    ) {
    }

    public function paging(int $page): CatalogPaging
    {
        return new CatalogPaging($this->size, (self::reachable($page) - 1) * $this->size);
    }

    /**
     * Within the pages a visitor can reach, so a made-up page number never asks the database for a huge offset.
     */
    public static function reachable(int $page): int
    {
        return min(max(1, $page), self::MAX_PAGE);
    }

    public function count(int $total): int
    {
        return (int) ceil($total / $this->size);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Symfony;

use Yiggle\Hive\Catalog\Application\Activity\CatalogActivity;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivityLogInterface;
use Yiggle\Hive\Catalog\Application\Activity\CatalogTrashInterface;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * Without Sulu there is no activity log and no trash: a removal is final.
 *
 * @internal
 */
final readonly class NoCatalogActivityLog implements CatalogActivityLogInterface, CatalogTrashInterface
{
    #[\Override]
    public function record(CatalogActivity $activity): void
    {
    }

    #[\Override]
    public function product(Product $product, string $title): void
    {
    }

    #[\Override]
    public function category(Category $category): void
    {
    }

    #[\Override]
    public function productIds(): array
    {
        return [];
    }
}

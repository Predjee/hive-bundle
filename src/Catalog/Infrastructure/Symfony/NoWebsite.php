<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Symfony;

use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * Without Sulu there are no product pages to keep in step.
 *
 * @internal
 */
final readonly class NoWebsite implements WebsitePublicationInterface
{
    #[\Override]
    public function productChanged(Product $product): void
    {
    }

    #[\Override]
    public function offerChanged(string $productId): void
    {
    }

    #[\Override]
    public function productRemoved(string $productId): void
    {
    }

    #[\Override]
    public function categoryChanged(Category $category): void
    {
    }

    #[\Override]
    public function categoryRemoved(string $categoryId): void
    {
    }
}

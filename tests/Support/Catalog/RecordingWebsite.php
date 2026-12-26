<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Catalog;

use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * Remembers which products it was told about.
 */
final class RecordingWebsite implements WebsitePublicationInterface
{
    /**
     * @var list<string>
     */
    public array $changed = [];

    /**
     * @var list<string>
     */
    public array $offers = [];

    #[\Override]
    public function productChanged(Product $product): void
    {
        $this->changed[] = $product->getId();
    }

    #[\Override]
    public function offerChanged(string $productId): void
    {
        $this->offers[] = $productId;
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

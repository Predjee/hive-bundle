<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Trash;

use Sulu\Bundle\TrashBundle\Application\TrashManager\TrashManagerInterface;
use Yiggle\Hive\Catalog\Application\Activity\CatalogTrashInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * @internal
 */
final readonly class SuluCatalogTrash implements CatalogTrashInterface
{
    public const string TITLE = 'title';

    public function __construct(
        private TrashManagerInterface $trash,
    ) {
    }

    #[\Override]
    public function product(Product $product, string $title): void
    {
        $this->trash->store(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $product, [
            self::TITLE => $title,
        ]);
    }

    #[\Override]
    public function category(Category $category): void
    {
        $this->trash->store(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $category);
    }
}

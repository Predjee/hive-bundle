<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Trash;

use Doctrine\ORM\EntityManagerInterface;
use Sulu\Bundle\TrashBundle\Application\TrashManager\TrashManagerInterface;
use Sulu\Bundle\TrashBundle\Domain\Model\TrashItemInterface;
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
        private EntityManagerInterface $em,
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

    #[\Override]
    public function productIds(): array
    {
        /** @var list<string> */
        return $this->em->createQueryBuilder()
            ->select('item.resourceId')
            ->from(TrashItemInterface::class, 'item')
            ->where('item.resourceKey = :products')
            ->setParameter('products', CatalogAdminKeys::RESOURCE_KEY_PRODUCTS)
            ->getQuery()
            ->getSingleColumnResult();
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogUsageInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Catalog\Domain\Model\ValueRow;

/**
 * @internal
 */
final readonly class DoctrineCatalogUsage implements CatalogUsageInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[\Override]
    public function productTypesUsing(Attribute $attribute): int
    {
        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(link.productType)')
            ->from(ProductTypeAttribute::class, 'link')
            ->where('link.attribute = :attribute')
            ->setParameter('attribute', $attribute->getId())
            ->getQuery()
            ->getSingleScalarResult();
    }

    #[\Override]
    public function attributesIn(AttributeGroup $group): int
    {
        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(attribute.id)')
            ->from(Attribute::class, 'attribute')
            ->where('attribute.group = :group')
            ->setParameter('group', $group->getId())
            ->getQuery()
            ->getSingleScalarResult();
    }

    #[\Override]
    public function productsOf(ProductType $productType): int
    {
        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(product.id)')
            ->from(Product::class, 'product')
            ->where('product.productType = :productType')
            ->setParameter('productType', $productType->getId())
            ->getQuery()
            ->getSingleScalarResult();
    }

    #[\Override]
    public function productsWithValuesFor(Attribute $attribute, ?ProductType $productType = null): int
    {
        $query = $this->entityManager->createQueryBuilder()
            ->select('COUNT(DISTINCT row.product)')
            ->from(ValueRow::class, 'row')
            ->where('row.attribute = :attribute')
            ->setParameter('attribute', $attribute->getId());
        if ($productType instanceof ProductType) {
            $query->join('row.product', 'product')
                ->andWhere('product.productType = :productType')
                ->setParameter('productType', $productType->getId());
        }

        return (int) $query->getQuery()->getSingleScalarResult();
    }

    #[\Override]
    public function productIdsThatCanHave(Attribute $attribute): array
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select('DISTINCT product.id AS id')
            ->from(Product::class, 'product')
            ->join(ProductTypeAttribute::class, 'link', 'WITH', 'link.productType = product.productType AND link.attribute = :attribute')
            ->setParameter('attribute', $attribute->getId())
            ->getQuery()
            ->getSingleColumnResult();

        return array_values(array_map(strval(...), $rows));
    }

    #[\Override]
    public function productsChoosing(AttributeOption $option): int
    {
        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(DISTINCT row.product)')
            ->from(ValueRow::class, 'row')
            ->where('row.option = :option')
            ->setParameter('option', $option->getId())
            ->getQuery()
            ->getSingleScalarResult();
    }
}

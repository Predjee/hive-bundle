<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogUsageInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;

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
}

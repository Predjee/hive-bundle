<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Catalog\Application\Stock\LowStockLevelsInterface;
use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * The number of the item's product type.
 *
 * @internal
 */
final readonly class DoctrineLowStockLevels implements LowStockLevelsInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function lowLevelsOf(array $itemIds): array
    {
        /** @var list<array{productId: string, variantId: string|null, low: int}> $rows */
        $rows = $itemIds === [] ? [] : $this->em->createQueryBuilder()
            ->select('product.id AS productId', 'variant.id AS variantId', 'type.lowStockAt AS low')
            ->from(Product::class, 'product')
            ->join('product.productType', 'type')
            ->leftJoin('product.variants', 'variant')
            ->where('product.id IN (:items) OR variant.id IN (:items)')
            ->andWhere('type.lowStockAt IS NOT NULL')
            ->setParameter('items', $itemIds)
            ->getQuery()
            ->getArrayResult();
        $levels = array_column($rows, 'low', 'variantId') + array_column($rows, 'low', 'productId');

        return array_intersect_key($levels, array_flip($itemIds));
    }
}

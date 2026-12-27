<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductPlacement;
use Yiggle\Hive\Catalog\Domain\Repository\PlacementRepositoryInterface;

/**
 * @extends ServiceEntityRepository<ProductPlacement>
 *
 * @internal
 */
final class DoctrinePlacementRepository extends ServiceEntityRepository implements PlacementRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProductPlacement::class);
    }

    #[\Override]
    public function ofProduct(Product $product): array
    {
        /** @var list<ProductPlacement> */
        return $this->findBy([
            'product' => $product->getId(),
        ]);
    }

    #[\Override]
    public function inCategory(Category $category): array
    {
        /** @var list<ProductPlacement> */
        return $this->findBy([
            'category' => $category->getId(),
        ], [
            'position' => 'ASC',
        ]);
    }

    #[\Override]
    public function nextPosition(Category $category): int
    {
        return 1 + (int) $this->createQueryBuilder('placement')
            ->select('MAX(placement.position)')
            ->where('placement.category = :category')
            ->setParameter('category', $category->getId())
            ->getQuery()
            ->getSingleScalarResult();
    }

    #[\Override]
    public function add(ProductPlacement $placement): void
    {
        $this->getEntityManager()->persist($placement);
    }

    #[\Override]
    public function remove(ProductPlacement $placement): void
    {
        $this->getEntityManager()->remove($placement);
    }
}

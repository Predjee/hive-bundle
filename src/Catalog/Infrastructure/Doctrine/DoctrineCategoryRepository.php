<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Category>
 *
 * @internal
 */
final class DoctrineCategoryRepository extends ServiceEntityRepository implements CategoryRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    #[\Override]
    public function get(string $id): ?Category
    {
        return $this->find($id);
    }

    #[\Override]
    public function all(): array
    {
        /** @var list<Category> */
        return $this->createQueryBuilder('category')
            ->leftJoin('category.labels', 'label')
            ->addSelect('label')
            ->orderBy('category.depth', 'ASC')
            ->addOrderBy('category.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    #[\Override]
    public function add(Category $category): void
    {
        $this->getEntityManager()->persist($category);
    }

    #[\Override]
    public function remove(Category $category): void
    {
        $this->getEntityManager()->remove($category);
    }

    #[\Override]
    public function childrenOf(Category $category): int
    {
        return (int) $this->createQueryBuilder('category')
            ->select('COUNT(category.id)')
            ->where('category.parent = :parent')
            ->setParameter('parent', $category->getId())
            ->getQuery()
            ->getSingleScalarResult();
    }

    #[\Override]
    public function depthBelow(Category $category): int
    {
        $deepest = $this->createQueryBuilder('category')
            ->select('MAX(category.depth)')
            ->where('category.path LIKE :subtree')
            ->setParameter('subtree', addcslashes($category->getPath(), '%_') . '%')
            ->getQuery()
            ->getSingleScalarResult();

        return max(0, (int) $deepest - $category->getDepth());
    }

    #[\Override]
    public function movePaths(string $oldPath, Category $category, int $oldDepth): void
    {
        $this->getEntityManager()->createQueryBuilder()
            ->update(Category::class, 'category')
            ->set('category.path', 'CONCAT(:newPath, SUBSTRING(category.path, :cut))')
            ->set('category.depth', 'category.depth + :shift')
            ->where('category.path LIKE :subtree')
            ->andWhere('category.id != :moved')
            ->setParameter('newPath', $category->getPath())
            ->setParameter('cut', \strlen($oldPath) + 1)
            ->setParameter('shift', $category->getDepth() - $oldDepth)
            ->setParameter('subtree', addcslashes($oldPath, '%_') . '%')
            ->setParameter('moved', $category->getId())
            ->getQuery()
            ->execute();
    }
}

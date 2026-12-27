<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Catalog\Application\Channel\ProductChannels;
use Yiggle\Hive\Catalog\Application\Website\ShownProductsQueryInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Completeness;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductPlacement;
use Yiggle\Hive\Catalog\Domain\Model\ValueRow;

/**
 * @internal
 */
final readonly class DoctrineShownProductsQuery implements ShownProductsQueryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProductChannels $channels,
    ) {
    }

    #[\Override]
    public function find(string $locale, ?string $categoryId, bool $withSubcategories, array $productTypeIds, ?int $limit, int $offset): array
    {
        $query = $this->query($locale, $categoryId, $withSubcategories, $productTypeIds)
            ->select('product.id AS id', 'name.stringValue AS productName', 'MIN(placement.position) AS HIDDEN place')
            ->groupBy('product.id', 'name.stringValue')
            ->setFirstResult($offset)
            ->setMaxResults($limit);
        if ($categoryId !== null) {
            $query->orderBy('place', 'ASC');
        }
        $query->addOrderBy('name.stringValue', 'ASC');

        return array_map(static fn (array $row): array => [
            'id' => (string) $row['id'],
            'name' => (string) $row['productName'],
        ], array_values($query->getQuery()->getArrayResult()));
    }

    #[\Override]
    public function count(string $locale, ?string $categoryId, bool $withSubcategories, array $productTypeIds): int
    {
        return (int) $this->query($locale, $categoryId, $withSubcategories, $productTypeIds)
            ->select('COUNT(DISTINCT product.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    #[\Override]
    public function places(array $productIds): array
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select('DISTINCT product.id AS productId', 'IDENTITY(product.productType) AS type', 'category.path AS path')
            ->from(Product::class, 'product')
            ->leftJoin(ProductPlacement::class, 'placement', 'WITH', 'placement.product = product')
            ->leftJoin('placement.category', 'category')
            ->where('product.id IN (:ids)')
            ->setParameter('ids', $productIds)
            ->getQuery()
            ->getArrayResult();

        return array_values(array_map(static fn (array $row): array => [
            'product' => (string) $row['productId'],
            'type' => (string) $row['type'],
            'path' => (string) $row['path'],
        ], $rows));
    }

    /**
     * @param list<string> $productTypeIds
     */
    private function query(string $locale, ?string $categoryId, bool $withSubcategories, array $productTypeIds): QueryBuilder
    {
        $query = $this->entityManager->createQueryBuilder()
            ->from(Product::class, 'product')
            ->join(Completeness::class, 'completeness', 'WITH', 'completeness.ownerId = product.id AND completeness.locale = :locale AND completeness.complete = true')
            ->leftJoin(ValueRow::class, 'name', 'WITH', 'name.ownerId = product.id AND name.locale = :locale AND name.attribute = (SELECT nameProperty.id FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Attribute nameProperty WHERE nameProperty.code = :name)')
            ->leftJoin(ProductPlacement::class, 'placement', 'WITH', 'placement.product = product')
            ->leftJoin('placement.category', 'category')
            ->where('product.enabled = true')
            ->setParameter('locale', $locale)
            ->setParameter('name', Attribute::NAME);
        $channel = $this->channels->current();
        if ($channel !== null) {
            $query->andWhere('NOT EXISTS (SELECT absent.productId FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\HiddenOnChannel absent WHERE absent.productId = product.id AND absent.channel = :channel)')->setParameter('channel', $channel);
        }
        if ($productTypeIds !== []) {
            $query->andWhere('product.productType IN (:types)')->setParameter('types', $productTypeIds);
        }
        if ($categoryId !== null) {
            $withSubcategories
                ? $query->andWhere('category.path LIKE :subtree')->setParameter('subtree', '%/' . addcslashes($categoryId, '%_') . '/%')
                : $query->andWhere('category.id = :category')->setParameter('category', $categoryId);
        }

        return $query;
    }
}

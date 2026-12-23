<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Catalog\Application\Admin\ProductListQueryInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Completeness;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ValueRow;

/**
 * One query for a page and one for its total, whatever the number of products or variants.
 *
 * @internal
 */
final readonly class DoctrineProductListQuery implements ProductListQueryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[\Override]
    public function page(string $locale, int $page, int $limit, ?string $search, ?bool $complete = null, ?array $ids = null): array
    {
        $rows = $this->query($locale, $search, $complete, $ids)
            ->select('product.id AS id', 'name.stringValue AS productName', 'IDENTITY(product.productType) AS productType', 'product.sku AS sku', 'product.enabled AS enabled')
            ->addSelect('(SELECT COUNT(variant.id) FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Variant variant WHERE variant.product = product) AS variants')
            ->addSelect('completeness.filled AS filled', 'completeness.required AS required', 'completeness.complete AS complete')
            ->orderBy('product.createdAt', 'DESC')
            ->addOrderBy('product.id', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return [
            'items' => array_values(array_map(static fn (array $row): array => [
                'id' => (string) $row['id'],
                'name' => \is_string($row['productName']) ? $row['productName'] : null,
                'productType' => (string) $row['productType'],
                'sku' => \is_string($row['sku']) ? $row['sku'] : null,
                'enabled' => (bool) $row['enabled'],
                'variants' => (int) $row['variants'],
                'filled' => (int) $row['filled'],
                'required' => (int) $row['required'],
                'complete' => (bool) $row['complete'],
            ], $rows)),
            'total' => (int) $this->query($locale, $search, $complete, $ids)->select('COUNT(product.id)')->getQuery()->getSingleScalarResult(),
        ];
    }

    /**
     * @param list<string>|null $ids
     */
    private function query(string $locale, ?string $search, ?bool $complete, ?array $ids): QueryBuilder
    {
        $query = $this->entityManager->createQueryBuilder()
            ->from(Product::class, 'product')
            ->leftJoin(ValueRow::class, 'name', 'WITH', 'name.product = product AND name.variant IS NULL AND name.locale = :locale AND name.attribute = (SELECT nameProperty.id FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Attribute nameProperty WHERE nameProperty.code = :name)')
            ->leftJoin(Completeness::class, 'completeness', 'WITH', 'completeness.ownerId = product.id AND completeness.locale = :locale')
            ->setParameter('locale', $locale)
            ->setParameter('name', Attribute::NAME);
        if ($complete !== null) {
            $query->andWhere('COALESCE(completeness.complete, false) = :complete')->setParameter('complete', $complete);
        }
        if ($ids !== null) {
            $query->andWhere('product.id IN (:ids)')->setParameter('ids', $ids === [] ? [''] : $ids);
        } elseif ($search !== null) {
            $query->andWhere('LOWER(name.stringValue) LIKE :search OR LOWER(product.sku) LIKE :search')
                ->setParameter('search', '%' . addcslashes(mb_strtolower($search), '%_\\') . '%');
        }

        return $query;
    }
}

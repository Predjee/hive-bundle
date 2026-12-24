<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListQueryInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Domain\Model\Completeness;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ValueKey;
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
    public function page(string $locale, int $page, int $limit, ?string $search, ProductListFilter $filter, ?array $ids = null): array
    {
        $rows = $this->query($locale, $search, $filter, $ids)
            ->select('product.id AS id', 'name.stringValue AS productName', 'IDENTITY(product.productType) AS productType', 'product.sku AS sku', 'product.enabled AS enabled')
            ->addSelect('(SELECT COUNT(variant.id) FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Variant variant WHERE variant.product = product) AS variants')
            ->addSelect('completeness.filled AS filled', 'completeness.required AS required', 'completeness.complete AS complete')
            ->addSelect('(SELECT MIN(image.referenceId) FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\ValueRow image, Yiggle\\Hive\\Catalog\\Domain\\Model\\ProductTypeAttribute imageRole WHERE image.product = product AND image.variant IS NULL AND image.position = 0 AND image.locale IN (:locale, :allLocales) AND imageRole.productType = product.productType AND imageRole.attribute = image.attribute AND imageRole.role = :imageRole) AS imageId')
            ->setParameter('allLocales', ValueKey::ALL_LOCALES)
            ->setParameter('imageRole', AttributeRole::Image->value)
            ->orderBy('product.createdAt', 'DESC')
            ->addOrderBy('product.id', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return [
            'items' => $this->rows($rows),
            'total' => $this->count($locale, $search, $filter, $ids),
        ];
    }

    #[\Override]
    public function count(string $locale, ?string $search, ProductListFilter $filter, ?array $ids = null): int
    {
        return (int) $this->query($locale, $search, $filter, $ids)->select('COUNT(product.id)')->getQuery()->getSingleScalarResult();
    }

    #[\Override]
    public function ids(string $locale, ?string $search, ProductListFilter $filter, ?array $ids = null): array
    {
        return array_values(array_map(strval(...), array_column($this->query($locale, $search, $filter, $ids)
            ->select('product.id AS id')
            ->orderBy('product.createdAt', 'DESC')
            ->addOrderBy('product.id', 'DESC')
            ->getQuery()
            ->getArrayResult(), 'id')));
    }

    /**
     * @param array<array-key, mixed> $rows
     *
     * @return list<array{id: string, name: ?string, productType: string, sku: ?string, enabled: bool, variants: int, filled: int, required: int, complete: bool, incompleteIn: list<string>, imageId: ?int}>
     */
    private function rows(array $rows): array
    {
        $incomplete = $this->incompleteIn(array_values(array_map(static fn (array $row): string => (string) $row['id'], $rows)));

        return array_values(array_map(static fn (array $row): array => [
            'id' => (string) $row['id'],
            'name' => \is_string($row['productName']) ? $row['productName'] : null,
            'productType' => (string) $row['productType'],
            'sku' => \is_string($row['sku']) ? $row['sku'] : null,
            'enabled' => (bool) $row['enabled'],
            'variants' => (int) $row['variants'],
            'filled' => (int) $row['filled'],
            'required' => (int) $row['required'],
            'complete' => (bool) $row['complete'],
            'incompleteIn' => $incomplete[(string) $row['id']] ?? [],
            'imageId' => is_numeric($row['imageId'] ?? null) ? (int) $row['imageId'] : null,
        ], $rows));
    }

    /**
     * @param list<string> $productIds
     *
     * @return array<string, list<string>> per product, the locales it is not complete in
     */
    private function incompleteIn(array $productIds): array
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select('completeness.ownerId AS ownerId', 'completeness.locale AS locale')
            ->from(Completeness::class, 'completeness')
            ->where('completeness.ownerId IN (:ids)')
            ->andWhere('completeness.complete = false')
            ->orderBy('completeness.locale')
            ->setParameter('ids', $productIds === [] ? [''] : $productIds)
            ->getQuery()
            ->getArrayResult();
        $incomplete = [];
        foreach ($rows as $row) {
            $incomplete[(string) $row['ownerId']][] = (string) $row['locale'];
        }

        return $incomplete;
    }

    /**
     * @param list<string>|null $ids
     */
    private function query(string $locale, ?string $search, ProductListFilter $filter, ?array $ids): QueryBuilder
    {
        $query = $this->entityManager->createQueryBuilder()
            ->from(Product::class, 'product')
            ->leftJoin(ValueRow::class, 'name', 'WITH', 'name.product = product AND name.variant IS NULL AND name.locale = :locale AND name.attribute = (SELECT nameProperty.id FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Attribute nameProperty WHERE nameProperty.code = :name)')
            ->leftJoin(Completeness::class, 'completeness', 'WITH', 'completeness.ownerId = product.id AND completeness.locale = :locale')
            ->setParameter('locale', $locale)
            ->setParameter('name', Attribute::NAME);
        $this->narrow($query, $filter);
        if ($ids !== null) {
            $query->andWhere('product.id IN (:ids)')->setParameter('ids', $ids === [] ? [''] : $ids);
        } elseif ($search !== null) {
            $query->andWhere('LOWER(name.stringValue) LIKE :search OR LOWER(product.sku) LIKE :search')
                ->setParameter('search', '%' . addcslashes(mb_strtolower($search), '%_\\') . '%');
        }

        return $query;
    }

    private function narrow(QueryBuilder $query, ProductListFilter $filter): void
    {
        if ($filter->complete !== null) {
            $query->andWhere('COALESCE(completeness.complete, false) = :complete')->setParameter('complete', $filter->complete);
        }
        if ($filter->enabled !== null) {
            $query->andWhere('product.enabled = :enabled')->setParameter('enabled', $filter->enabled);
        }
        if ($filter->productTypeIds !== []) {
            $query->andWhere('product.productType IN (:productTypes)')->setParameter('productTypes', $filter->productTypeIds);
        }
        if ($filter->categoryIds !== []) {
            $query->andWhere('EXISTS (SELECT IDENTITY(placement.product) FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\ProductPlacement placement JOIN placement.category placed, Yiggle\\Hive\\Catalog\\Domain\\Model\\Category chosen WHERE placement.product = product AND chosen.id IN (:categories) AND placed.path LIKE CONCAT(chosen.path, \'%\'))')
                ->setParameter('categories', $filter->categoryIds);
        }
        if ($filter->choices !== []) {
            // Choice ids belong to one property each, so matching as many properties as were filtered is an AND.
            $query->andWhere('product.id IN (SELECT IDENTITY(choice.product) FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\ValueRow choice WHERE choice.option IN (:choices) GROUP BY choice.product HAVING COUNT(DISTINCT choice.attribute) = :properties)')
                ->setParameter('choices', $filter->choiceIds())
                ->setParameter('properties', \count($filter->choices));
        }
    }
}

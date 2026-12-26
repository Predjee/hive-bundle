<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListQueryInterface;
use Yiggle\Hive\Catalog\Application\Admin\StockStanding;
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
    /**
     * Every sellable item counted (the product, or each of its variants) and none left.
     */
    private const string SOLD_OUT = 'EXISTS (SELECT kept.itemId FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Stock kept WHERE kept.product = product)'
        . ' AND NOT EXISTS (SELECT remaining.itemId FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Stock remaining WHERE remaining.product = product AND remaining.onHand > 0)'
        . ' AND NOT EXISTS (SELECT uncounted.id FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Variant uncounted WHERE uncounted.product = product AND NOT EXISTS (SELECT own.itemId FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Stock own WHERE own.variant = uncounted))';

    /**
     * An item at or below its type's number.
     */
    private const string LOW = 'EXISTS (SELECT low.itemId FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Stock low, Yiggle\\Hive\\Catalog\\Domain\\Model\\ProductType lowType'
        . ' WHERE low.product = product AND lowType = product.productType AND low.onHand <= lowType.lowStockAt)';

    private const string DRAFT = 'EXISTS (SELECT draft.productId FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\ProductDraft draft WHERE draft.productId = product.id)';

    private const string LEAST_LEFT = '(SELECT MIN(lowest.onHand) FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Stock lowest, Yiggle\\Hive\\Catalog\\Domain\\Model\\ProductType lowestType'
        . ' WHERE lowest.product = product AND lowestType = product.productType AND lowest.onHand <= lowestType.lowStockAt) AS lowLeft';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProductListNames $names,
    ) {
    }

    #[\Override]
    public function page(string $locale, int $page, int $limit, ?string $search, ProductListFilter $filter, ?array $ids = null): array
    {
        $rows = $this->query($locale, $search, $filter, $ids)
            ->select('product.id AS id', 'name.stringValue AS productName', 'IDENTITY(product.productType) AS productType', 'product.sku AS sku', 'product.enabled AS enabled')
            ->addSelect('(SELECT COUNT(variant.id) FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Variant variant WHERE variant.product = product) AS variants')
            ->addSelect('completeness.filled AS filled', 'completeness.required AS required', 'completeness.complete AS complete', 'completeness.missing AS missing')
            ->addSelect('(SELECT SUM(stock.onHand) FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Stock stock WHERE stock.product = product) AS onHand')
            ->addSelect('(SELECT COUNT(stockItem.itemId) FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Stock stockItem WHERE stockItem.product = product) AS counted')
            ->addSelect(self::LEAST_LEFT)
            ->addSelect('(SELECT COUNT(prepared.productId) FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\ProductDraft prepared WHERE prepared.productId = product.id) AS drafts')
            ->addSelect('(SELECT MIN(image.referenceId) FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\ValueRow image, Yiggle\\Hive\\Catalog\\Domain\\Model\\ProductTypeAttribute imageRole WHERE image.ownerId = product.id AND image.position = 0 AND image.locale IN (:locale, :allLocales) AND imageRole.productType = product.productType AND imageRole.attribute = image.attribute AND imageRole.role = :imageRole) AS imageId')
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
     * @return list<array{id: string, name: ?string, productType: string, sku: ?string, enabled: bool, variants: int, filled: int, required: int, complete: bool, hasDraft: bool, missing: list<string>, incompleteIn: list<string>, imageId: ?int, onHand: ?int, stock: ?string, lowLeft: ?int}>
     */
    private function rows(array $rows): array
    {
        $incomplete = $this->incompleteIn(array_values(array_map(static fn (array $row): string => (string) $row['id'], $rows)));
        $names = $this->names->of($rows);

        return array_values(array_map(static fn (array $row): array => [
            'id' => (string) $row['id'],
            'name' => $names[(string) $row['id']] ?? null,
            'productType' => (string) $row['productType'],
            'sku' => \is_string($row['sku']) ? $row['sku'] : null,
            'enabled' => (bool) $row['enabled'],
            'variants' => (int) $row['variants'],
            'filled' => (int) $row['filled'],
            'required' => (int) $row['required'],
            'complete' => (bool) $row['complete'],
            'hasDraft' => (int) $row['drafts'] > 0,
            'missing' => self::codes($row['missing'] ?? null),
            'incompleteIn' => $incomplete[(string) $row['id']] ?? [],
            'imageId' => is_numeric($row['imageId'] ?? null) ? (int) $row['imageId'] : null,
        ] + self::stock($row), $rows));
    }

    /**
     * @return list<string>
     */
    private static function codes(mixed $missing): array
    {
        $codes = \is_string($missing) ? json_decode($missing, true) : $missing;

        return \is_array($codes) ? array_values(array_filter($codes, is_string(...))) : [];
    }

    /**
     * What is left of a product whose every item is counted, whether that is none, and the least left of an item that
     * runs low.
     *
     * @param array<array-key, mixed> $row
     *
     * @return array{onHand: ?int, stock: ?string, lowLeft: ?int}
     */
    private static function stock(array $row): array
    {
        $allCounted = (int) $row['counted'] > 0 && (int) $row['counted'] >= max(1, (int) $row['variants']);
        $onHand = $allCounted ? (int) $row['onHand'] : null;
        $lowLeft = is_numeric($row['lowLeft'] ?? null) ? (int) $row['lowLeft'] : null;

        return [
            'onHand' => $onHand,
            'stock' => match (true) {
                $onHand === 0 => StockStanding::SoldOut->value,
                $lowLeft !== null => StockStanding::Low->value,
                default => null,
            },
            'lowLeft' => $lowLeft,
        ];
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
            ->leftJoin(ValueRow::class, 'name', 'WITH', 'name.ownerId = product.id AND name.locale = :locale AND name.attribute = (SELECT nameProperty.id FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Attribute nameProperty WHERE nameProperty.code = :name)')
            ->leftJoin(Completeness::class, 'completeness', 'WITH', 'completeness.ownerId = product.id AND completeness.locale = :locale')
            ->setParameter('locale', $locale)
            ->setParameter('name', Attribute::NAME);
        $this->narrow($query, $filter);
        if ($search !== null) {
            $this->names->search($query, $search, $ids);
        } elseif ($ids !== null) {
            $query->andWhere('product.id IN (:ids)')->setParameter('ids', $ids === [] ? [''] : $ids);
        }

        return $query;
    }

    private function narrow(QueryBuilder $query, ProductListFilter $filter): void
    {
        match ($filter->standing->stock) {
            StockStanding::SoldOut => $query->andWhere(self::SOLD_OUT),
            StockStanding::Low => $query->andWhere(self::LOW),
            null => null,
        };
        if ($filter->standing->complete !== null) {
            $query->andWhere('COALESCE(completeness.complete, false) = :complete')->setParameter('complete', $filter->standing->complete);
        }
        if ($filter->standing->enabled !== null) {
            $query->andWhere('product.enabled = :enabled')->setParameter('enabled', $filter->standing->enabled);
        }
        if ($filter->standing->hasDraft) {
            $query->andWhere(self::DRAFT);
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

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListQueryInterface;
use Yiggle\Hive\Catalog\Application\View\ItemSearchInterface;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Catalog\Domain\Model\ValueRow;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * @internal
 */
final readonly class DoctrineItemSearch implements ItemSearchInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private ProductListQueryInterface $products,
    ) {
    }

    #[\Override]
    public function withBarcode(string $barcode): array
    {
        /** @var list<string> $owners */
        $owners = $this->em->createQuery('SELECT DISTINCT value.ownerId FROM ' . ValueRow::class . ' value JOIN value.product product, ' . ProductTypeAttribute::class . ' used WHERE used.productType = product.productType AND used.attribute = value.attribute AND used.role = :role AND value.stringValue = :barcode')
            ->setParameters([
                'role' => AttributeRole::Barcode,
                'barcode' => $barcode,
            ])
            ->getSingleColumnResult();

        return $this->itemsOf($owners);
    }

    #[\Override]
    public function named(string $text, string $locale, int $limit): array
    {
        return \array_slice($this->itemsOf(\array_slice($this->products->ids($locale, $text, new ProductListFilter()), 0, $limit)), 0, $limit);
    }

    #[\Override]
    public function itemsOf(array $ids): array
    {
        /** @var list<array{id: string, product: string}> $rows */
        $rows = $ids === [] ? [] : $this->em->createQuery('SELECT variant.id AS id, IDENTITY(variant.product) AS product FROM ' . Variant::class . ' variant WHERE variant.product IN (:products) ORDER BY variant.position')
            ->setParameter('products', $ids)
            ->getArrayResult();
        $items = [];
        foreach ($ids as $id) {
            $items = [...$items, ...array_column(array_filter($rows, static fn (array $row): bool => $row['product'] === $id), 'id') ?: [$id]];
        }

        return $items;
    }
}

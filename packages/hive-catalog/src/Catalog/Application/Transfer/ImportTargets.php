<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

use Yiggle\Hive\Catalog\Application\Job\ItemRefused;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * What a row is about: a product or variant found by its external ID, else its article number; a product type by its
 * code; categories by their external ID or id.
 *
 * @internal
 */
final readonly class ImportTargets
{
    private const string ERROR = 'yiggle_hive.catalog.transfer.error.';

    public function __construct(
        private ProductRepositoryInterface $products,
        private ProductTypeRepositoryInterface $types,
        private CategoryRepositoryInterface $categories,
        private LinkedItemCells $links,
        private ChoiceCells $choices,
    ) {
    }

    /**
     * @param array<string, string>         $cells
     * @param array<string, TransferColumn> $columns
     * @param list<string>                  $expected keys of products a trial may miss, as the file makes them
     * @param string|null                   $newIn    the language of names that become new choices, null to refuse those
     *
     * @return array<string, string> the cells, with ids where they choose or link
     *
     * @throws ItemRefused
     */
    public function resolved(array $cells, array $columns, array $expected, ?string $newIn): array
    {
        return $this->links->resolve($this->choices->resolve($cells, $columns, $newIn), $columns, $expected);
    }

    public function product(string $externalId, string $sku): ?Product
    {
        $product = $externalId === '' ? null : $this->products->byExternalId($externalId);
        if ($product !== null || $sku === '') {
            return $product;
        }
        $owner = $this->products->skuOwner($sku);

        return $owner === null ? null : $this->products->get($owner);
    }

    /**
     * The product a variant row names as its parent, by the product's external ID or article number.
     */
    public function parent(string $key): ?Product
    {
        return $this->product($key, $key);
    }

    public function variant(Product $product, string $externalId, string $sku): ?Variant
    {
        foreach ($product->getVariants() as $variant) {
            if (($externalId !== '' && $variant->getExternalId() === $externalId) || ($sku !== '' && $variant->getSku() === $sku)) {
                return $variant;
            }
        }

        return null;
    }

    /**
     * @throws ItemRefused
     */
    public function type(string $code, ?Product $product): ProductType
    {
        if ($product !== null) {
            return $code === '' || $code === $product->getProductType()->getCode()->value
                ? $product->getProductType()
                : throw new ItemRefused(self::ERROR . 'type_differs', [
                    '{type}' => $code,
                ]);
        }

        return $this->types->getByCode($code) ?? throw new ItemRefused(self::ERROR . 'unknown_type', [
            '{type}' => $code,
        ]);
    }

    /**
     * @return list<string> category ids
     *
     * @throws ItemRefused
     */
    public function categoryIds(string $cell): array
    {
        return $this->categoriesOf(CellCodec::list($cell));
    }

    /**
     * @param list<string> $keys external ids or ids
     *
     * @return list<string> category ids
     *
     * @throws ItemRefused
     */
    public function categoriesOf(array $keys): array
    {
        $byKey = [];
        foreach ($this->categories->all() as $category) {
            $byKey[$category->getId()] = $category;
            if ($category->getExternalId() !== null) {
                $byKey[$category->getExternalId()] = $category;
            }
        }

        return array_map(static fn (string $key): string => ($byKey[$key] ?? throw new ItemRefused(self::ERROR . 'unknown_category', [
            '{category}' => $key,
        ]))->getId(), $keys);
    }
}

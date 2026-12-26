<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Stock;

use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * Whether a product and each of its variants can be ordered: not counted, or something left. A product with variants
 * can be ordered while one active variant can.
 *
 * @internal
 */
final readonly class Availability
{
    public function __construct(
        private StockInterface $stock,
        private StockUse $use = new StockUse(),
    ) {
    }

    /**
     * Whether to say so at all.
     */
    public function isShown(): bool
    {
        return $this->use->shown;
    }

    /**
     * @return array{product: bool, variants: array<string, bool>} the variants by id
     */
    public function of(Product $product): array
    {
        return $this->ofAll([$product])[$product->getId()];
    }

    /**
     * In one read, however many there are.
     *
     * @param list<Product> $products
     *
     * @return array<string, array{product: bool, variants: array<string, bool>}> by product id
     */
    public function ofAll(array $products): array
    {
        $onHand = $this->stock->onHandOf(array_merge(...array_map(static fn (Product $product): array => [$product->getId(), ...array_map(static fn (Variant $variant): string => $variant->getId(), $product->getVariants())], $products)));
        $all = [];
        foreach ($products as $product) {
            $all[$product->getId()] = self::from($product, $onHand);
        }

        return $all;
    }

    /**
     * @param array<string, int> $onHand by item id
     *
     * @return array{product: bool, variants: array<string, bool>}
     */
    private static function from(Product $product, array $onHand): array
    {
        $variants = $product->getVariants();
        $free = static fn (string $id): bool => ($onHand[$id] ?? 1) > 0;
        $byVariant = [];
        foreach ($variants as $variant) {
            $byVariant[$variant->getId()] = $free($variant->getId());
        }

        return [
            'product' => $product->getProductType()->hasVariants()
                ? array_any($variants, static fn (Variant $variant): bool => $variant->isEnabled() && $byVariant[$variant->getId()])
                : $free($product->getId()),
            'variants' => $byVariant,
        ];
    }
}

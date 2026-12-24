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
    ) {
    }

    /**
     * @return array{product: bool, variants: array<string, bool>} the variants by id
     */
    public function of(Product $product): array
    {
        $variants = $product->getVariants();
        $onHand = $this->stock->onHandOf([$product->getId(), ...array_map(static fn (Variant $variant): string => $variant->getId(), $variants)]);
        $free = static fn (string $id): bool => ($onHand[$id] ?? 1) > 0;
        $byVariant = [];
        foreach ($variants as $variant) {
            $byVariant[$variant->getId()] = $free($variant->getId());
        }
        $product = $product->getProductType()->hasVariants()
            ? array_any($variants, static fn (Variant $variant): bool => $variant->isEnabled() && $byVariant[$variant->getId()])
            : $free($product->getId());

        return [
            'product' => $product,
            'variants' => $byVariant,
        ];
    }
}

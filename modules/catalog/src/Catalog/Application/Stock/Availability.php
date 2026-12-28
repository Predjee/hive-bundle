<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Stock;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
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
    /**
     * @param iterable<KeepsSellingInterface> $keepers
     */
    public function __construct(
        private StockInterface $stock,
        private StockUse $use = new StockUse(),
        #[AutowireIterator(KeepsSellingInterface::class)]
        private iterable $keepers = [],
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
     * Whether it can be ordered although nothing is there.
     */
    public function comesLater(string $itemId, string $productId): bool
    {
        return ($this->stock->onHandOf([$itemId])[$itemId] ?? 1) <= 0 && array_any([...$this->keepers], static fn (KeepsSellingInterface $keeper): bool => $keeper->among([
            $itemId => $productId,
        ]) !== []);
    }

    /**
     * Which of these products go on selling with nothing left, by what they say themselves.
     *
     * @param list<string> $productIds
     *
     * @return list<string>
     */
    public function sellOnOrder(array $productIds): array
    {
        return $productIds === [] ? [] : array_merge(...array_map(static fn (KeepsSellingInterface $keeper): array => $keeper->among(array_combine($productIds, $productIds)), array_values([...$this->keepers])));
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
        $onHand = $this->withoutKept($onHand, $products);
        $all = [];
        foreach ($products as $product) {
            $all[$product->getId()] = self::from($product, $onHand);
        }

        return $all;
    }

    /**
     * What can be ordered with nothing left counts as not counted.
     *
     * @param array<string, int> $onHand by item id
     * @param list<Product> $products
     *
     * @return array<string, int>
     */
    private function withoutKept(array $onHand, array $products): array
    {
        $gone = array_filter($onHand, static fn (int $units): bool => $units <= 0);
        $productOf = [];
        foreach ($gone === [] ? [] : $products as $product) {
            $ids = [$product->getId(), ...array_map(static fn (Variant $variant): string => $variant->getId(), $product->getVariants())];
            $productOf += array_fill_keys(array_keys(array_intersect_key($gone, array_flip($ids))), $product->getId());
        }
        foreach ($productOf === [] ? [] : $this->keepers as $keeper) {
            $onHand = array_diff_key($onHand, array_flip($keeper->among($productOf)));
        }

        return $onHand;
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

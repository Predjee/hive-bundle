<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\Stock\KeepsSellingInterface;
use Yiggle\Hive\Shop\Domain\Repository\TermsRepositoryInterface;

/**
 * What the shop sells without having it, and in how many days it is there. A variant without days of its own follows its product.
 *
 * @internal
 */
final readonly class LaterDelivery implements KeepsSellingInterface
{
    public function __construct(
        private TermsRepositoryInterface $terms,
        private ProductDirectoryInterface $products,
    ) {
    }

    #[\Override]
    public function among(array $productOf): array
    {
        return array_map(strval(...), array_keys($this->days($productOf)));
    }

    public function daysOf(string $itemId): ?int
    {
        $productId = $this->terms->sellsLater() ? $this->products->productIdOf($itemId) : null;

        return $productId === null ? null : $this->days([
            $itemId => $productId,
        ])[$itemId] ?? null;
    }

    /**
     * @param array<string, string> $productOf product id by item id
     *
     * @return array<string, int> by item id; what is not sold without stock is left out
     */
    public function days(array $productOf): array
    {
        $terms = $productOf === [] || ! $this->terms->sellsLater() ? [] : $this->terms->ofProducts(array_values(array_unique($productOf)));
        $days = [];
        foreach ($terms === [] ? [] : $productOf as $itemId => $productId) {
            $days[$itemId] = ($terms[$itemId] ?? null)?->getLaterDays() ?? ($terms[$productId] ?? null)?->getLaterDays();
        }

        return array_filter($days, static fn (?int $one): bool => $one !== null);
    }
}

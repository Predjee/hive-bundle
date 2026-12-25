<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Bridge;

use Yiggle\Hive\Catalog\Application\View\ProductView;

/**
 * Reads another shop, such as Sylius, by article number. A real one asks over HTTP and remembers the answers for a while.
 */
final class OutsideShopApi
{
    /**
     * @var array<string, array{cents: int, left: ?int, url: string}> by article number
     */
    public array $offers = [];

    /**
     * @return array{cents: int, left: ?int, url: string}|null
     */
    public function offer(?string $sku): ?array
    {
        return $this->offers[(string) $sku] ?? null;
    }

    /**
     * @return list<int> the prices of the product and its variants
     */
    public function cents(ProductView $product): array
    {
        return array_column(array_filter(array_map(fn (ProductView $item): ?array => $this->offer($item->sku()), [$product, ...$product->variants])), 'cents');
    }
}

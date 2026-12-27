<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce\Feed;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\HiveWooCommerce\Client\WooCommerceClient;
use Yiggle\HiveWooCommerce\Client\WooCommerceRefusal;

/**
 * What WooCommerce has per SKU, those of variations included.
 *
 * @internal
 */
final readonly class WooCommerceNumbers
{
    public function __construct(
        private WooCommerceClient $shop,
        #[Autowire(param: 'yiggle_hive.currency')]
        private string $currency,
    ) {
    }

    /**
     * @return list<array<string, mixed>> products and variations with a SKU
     *
     * @throws WooCommerceRefusal
     */
    public function all(): array
    {
        $items = [];
        foreach ($this->shop->all('products') as $product) {
            array_push($items, ...$this->itemsOf($product));
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $product
     *
     * @return list<array<string, mixed>>
     *
     * @throws WooCommerceRefusal
     */
    public function itemsOf(array $product): array
    {
        $items = [$product];
        if (($product['type'] ?? null) === 'variable') {
            array_push($items, ...$this->shop->all('products/' . $product['id'] . '/variations'));
        }

        return array_values(array_filter($items, static fn (array $item): bool => ($item['sku'] ?? '') !== ''));
    }

    /**
     * Only what WooCommerce counts itself; a variation can be counted with its product, which then says `parent`.
     *
     * @param list<array<string, mixed>> $items
     *
     * @return array<string, int>
     */
    public static function stock(array $items): array
    {
        $counted = array_filter($items, static fn (array $item): bool => ($item['manage_stock'] ?? false) === true && isset($item['stock_quantity']));

        return array_map(static fn (array $item): int => (int) $item['stock_quantity'], array_column($counted, null, 'sku'));
    }

    /**
     * The price of today, so a sale price while there is one.
     *
     * @param list<array<string, mixed>> $items
     *
     * @return array<string, int> in the smallest unit of the currency
     */
    public function prices(array $items): array
    {
        $priced = array_filter($items, static fn (array $item): bool => ($item['type'] ?? null) !== 'variable' && is_numeric($item['price'] ?? null));

        $units = 10 ** Currency::of($this->currency)->fractionDigits;

        return array_map(static fn (array $item): int => (int) round((float) $item['price'] * $units), array_column($priced, null, 'sku'));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce\Order;

use Yiggle\HiveWooCommerce\Client\WooCommerceClient;
use Yiggle\HiveWooCommerce\Client\WooCommerceRefusal;

/**
 * @internal
 */
final readonly class Articles
{
    public function __construct(
        private WooCommerceClient $shop,
    ) {
    }

    /**
     * @return array{product_id: int, variation_id?: int}|null null when WooCommerce has no such SKU
     *
     * @throws WooCommerceRefusal
     */
    public function find(string $articleNumber): ?array
    {
        /** @var list<array{id: int, sku: string, type: string, parent_id: int}> $found */
        $found = $this->shop->get('products', [
            'sku' => $articleNumber,
            'status' => 'any',
        ]);
        foreach ($found as $product) {
            // WooCommerce also answers with SKUs that only look alike.
            if ($product['sku'] === $articleNumber) {
                return $product['type'] === 'variation' ? [
                    'product_id' => $product['parent_id'],
                    'variation_id' => $product['id'],
                ] : [
                    'product_id' => $product['id'],
                ];
            }
        }

        return null;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;

/**
 * @internal
 */
final readonly class ProductPages implements ProductPagesInterface
{
    public function __construct(
        private CatalogUrlsInterface $urls,
        private ShownProductsQueryInterface $products,
    ) {
    }

    #[\Override]
    public function path(string $productId, ?string $variantId, string $locale): ?string
    {
        $path = parse_url($this->urls->url(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $productId, $locale) ?? '', \PHP_URL_PATH);

        return ! \is_string($path) || $path === '' ? null : $path . ($variantId === null ? '' : '?variant=' . rawurlencode($variantId));
    }

    #[\Override]
    public function shown(string $locale, int $limit, int $offset): array
    {
        return array_column($this->products->find($locale, null, false, [], $limit, $offset), 'id');
    }
}

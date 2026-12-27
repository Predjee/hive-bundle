<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * Where the website shows a product, for a link in a mail or a feed. Templates use `hive_product_url()`.
 *
 * @api
 *
 * @use-only
 */
interface ProductPagesInterface
{
    /**
     * Without scheme and host, so it also works for a mail that is made on a queue; null when the website has no page for it.
     */
    public function path(string $productId, ?string $variantId, string $locale): ?string;

    /**
     * Those the website shows in a language, by name, for a feed or a file.
     *
     * @return list<string> product ids
     */
    public function shown(string $locale, int $limit, int $offset): array;
}

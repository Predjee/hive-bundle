<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

/**
 * The products behind the links of a product, as visitors may see them.
 *
 * @api
 *
 * @use-only
 */
interface LinkedProductsInterface
{
    /**
     * Those shown in the language, each once and in the order of the links; a link to a variant gives its product.
     *
     * @param list<string> $links as `ProductView::links()` and `ProductView::goesWith()` give them
     *
     * @return array<string, ProductView> by product id
     */
    public function of(array $links, string $locale, int $limit): array;
}

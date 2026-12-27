<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

/**
 * A product as the website would show it with a form that is not saved yet. Nothing a preview does is stored.
 *
 * @internal
 */
interface ProductPreviewInterface
{
    /**
     * @param array<string, mixed> $form the product page's form as the admin sends it; empty shows the saved product
     */
    public function view(string $productId, array $form, string $locale): ?ProductView;
}

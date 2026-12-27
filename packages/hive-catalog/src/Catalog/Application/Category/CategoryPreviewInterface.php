<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Category;

use Yiggle\Hive\Catalog\Application\Website\CategoryPage;

/**
 * A category as the website would show it with a form that is not saved yet. Nothing a preview does is stored.
 *
 * @internal
 */
interface CategoryPreviewInterface
{
    /**
     * @param array<string, mixed> $form the category's form as the admin sends it; empty shows the saved category
     */
    public function page(string $categoryId, array $form, string $locale): ?CategoryPage;
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryFiltersInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategorySeoInput;
use Yiggle\Hive\Catalog\Application\Category\CategoryDataMapper;
use Yiggle\Hive\Catalog\Application\Category\CategoryPreviewInterface;
use Yiggle\Hive\Catalog\Application\Website\CategoryPage;
use Yiggle\Hive\Catalog\Application\Website\CategoryPages;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * Applies the form's name and order to the category in memory, rolled back afterwards; input the save would refuse
 * shows the category as it is stored.
 *
 * @internal
 */
final readonly class DoctrineCategoryPreview implements CategoryPreviewInterface
{
    public function __construct(
        private RolledBack $rolledBack,
        private CategoryRepositoryInterface $categories,
        private CategoryDataMapper $mapper,
        private CategoryPages $pages,
    ) {
    }

    #[\Override]
    public function page(string $categoryId, array $form, string $locale): ?CategoryPage
    {
        return $this->rolledBack->run(function () use ($categoryId, $form, $locale): ?CategoryPage {
            $category = $this->categories->get($categoryId);
            if ($category === null) {
                return null;
            }
            try {
                if ($form !== []) {
                    $this->mapper->apply($category, self::input($form), self::seo($form), $locale);
                    $this->mapper->offerFilters($category, self::filters($form));
                }
            } catch (CatalogRuleViolation) {
                $this->rolledBack->forget();
            }

            return $this->pages->page($categoryId, $locale);
        });
    }

    /**
     * @param array<string, mixed> $form
     */
    private static function filters(array $form): CategoryFiltersInput
    {
        $filters = $form['filters'] ?? null;

        return new CategoryFiltersInput(\is_array($filters) ? array_values(array_filter($filters, is_string(...))) : null);
    }

    /**
     * @param array<string, mixed> $form
     */
    private static function input(array $form): CategoryInput
    {
        $products = $form['products'] ?? null;

        return new CategoryInput(
            \is_string($form['name'] ?? null) ? $form['name'] : null,
            \is_string($form['slug'] ?? null) ? $form['slug'] : null,
            products: \is_array($products) ? array_values(array_filter($products, is_string(...))) : null,
        );
    }

    /**
     * @param array<string, mixed> $form
     */
    private static function seo(array $form): CategorySeoInput
    {
        return new CategorySeoInput(
            \is_string($form['seoTitle'] ?? null) ? $form['seoTitle'] : null,
            \is_string($form['seoDescription'] ?? null) ? $form['seoDescription'] : null,
            ($form['seoNoIndex'] ?? false) === true,
            ($form['seoHideInSitemap'] ?? false) === true,
        );
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Website;

use Sulu\Bundle\HttpCacheBundle\Cache\CacheManagerInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductValues;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Slug;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductSeoRepositoryInterface;

/**
 * A product's address is `/products/<its name>` and a category's `/categories/<its ancestors' and its own URL
 * parts>`, per locale; a locale without a name has none. Cached pages of the item are invalidated.
 *
 * @internal
 */
final readonly class SuluWebsitePublication implements WebsitePublicationInterface
{
    public const string PRODUCT_PREFIX = '/products/';

    public const string CATEGORY_PREFIX = '/categories/';

    public function __construct(
        private CatalogRoutes $routes,
        private ProductValues $values,
        private CategoryRepositoryInterface $categories,
        private ContentLocalesInterface $locales,
        private ProductSeoRepositoryInterface $seo,
        private ?CacheManagerInterface $cacheManager = null,
    ) {
    }

    #[\Override]
    public function productChanged(Product $product): void
    {
        $own = $this->seo->ofProduct($product);
        foreach ($this->locales->all() as $locale) {
            $name = $this->values->normalised($product, null, $locale)['name'] ?? null;
            $part = ($own[$locale] ?? null)?->getSlug() ?? (\is_string($name) && $name !== '' ? Slug::of($name) : null);
            // A product without a name in the language has no page there, also with a URL part of its own.
            $this->routes->set(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $product->getId(), $locale, \is_string($name) && $name !== '' && $part !== null && $part !== '' ? self::PRODUCT_PREFIX . $part : null);
        }
        $this->cacheManager?->invalidateReference(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $product->getId());
    }

    #[\Override]
    public function offerChanged(string $productId): void
    {
        $this->cacheManager?->invalidateReference(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $productId);
    }

    #[\Override]
    public function productRemoved(string $productId): void
    {
        $this->routes->removeAll(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $productId);
        $this->cacheManager?->invalidateReference(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $productId);
    }

    #[\Override]
    public function categoryChanged(Category $category): void
    {
        $byId = [];
        foreach ($this->categories->all() as $one) {
            $byId[$one->getId()] = $one;
        }
        $byId[$category->getId()] = $category;
        foreach ($byId as $one) {
            if (str_starts_with($one->getPath(), $category->getPath())) {
                $this->publishCategory($one, $byId);
            }
        }
    }

    #[\Override]
    public function categoryRemoved(string $categoryId): void
    {
        $this->routes->removeAll(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $categoryId);
        $this->cacheManager?->invalidateReference(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $categoryId);
    }

    /**
     * @param array<string, Category> $byId
     */
    private function publishCategory(Category $category, array $byId): void
    {
        foreach ($this->locales->all() as $locale) {
            $parts = [];
            foreach (array_filter(explode('/', $category->getPath())) as $id) {
                $parts[] = ($byId[$id] ?? null)?->getSlugs()[$locale] ?? null;
            }
            $this->routes->set(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $category->getId(), $locale, \in_array(null, $parts, true) ? null : self::CATEGORY_PREFIX . implode('/', $parts));
        }
        $this->cacheManager?->invalidateReference(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $category->getId());
    }
}

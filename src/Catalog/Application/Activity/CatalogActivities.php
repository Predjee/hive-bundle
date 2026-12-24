<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Activity;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Product\ProductTitle;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * Records an editor's change to a catalogue item under the item's own name and security context.
 *
 * @internal
 */
final readonly class CatalogActivities
{
    public function __construct(
        private CatalogActivityLogInterface $log,
        private ProductTitle $titles,
    ) {
    }

    public function product(string $event, Product $product, string $locale): void
    {
        $title = $this->titles->of($product, $locale);
        $this->log->record(new CatalogActivity($event, CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $product->getId(), $title, CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT));
    }

    /**
     * For an item that no longer exists, named as it was.
     */
    public function removed(string $resourceKey, string $id, string $title, string $securityContext): void
    {
        $this->log->record(new CatalogActivity(CatalogActivity::REMOVED, $resourceKey, $id, $title, $securityContext));
    }

    /**
     * For an item made again from the trash, named as it was.
     */
    public function restored(string $resourceKey, string $id, string $title, string $securityContext): void
    {
        $this->log->record(new CatalogActivity(CatalogActivity::RESTORED, $resourceKey, $id, $title, $securityContext));
    }

    public function category(string $event, Category $category, string $locale): void
    {
        $this->log->record(new CatalogActivity($event, CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $category->getId(), self::label($category->getNames(), $locale), CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT));
    }

    /**
     * A product type, property or tab, under its resource key.
     */
    public function setup(string $event, string $resourceKey, string $id, Labels $labels, string $locale): void
    {
        $this->log->record(new CatalogActivity($event, $resourceKey, $id, self::label($labels, $locale), CatalogAdminKeys::SETUP_SECURITY_CONTEXT));
    }

    public static function label(Labels $labels, string $locale): string
    {
        return $labels->in($locale) ?? $labels->first();
    }
}

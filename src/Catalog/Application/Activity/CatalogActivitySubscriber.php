<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Activity;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Admin\Event\CatalogSetupChanged;
use Yiggle\Hive\Catalog\Application\Admin\Event\CatalogSetupRemoved;
use Yiggle\Hive\Catalog\Domain\Event\CategoryChangedEvent;
use Yiggle\Hive\Catalog\Domain\Event\CategoryCreatedEvent;
use Yiggle\Hive\Catalog\Domain\Event\CategoryRemovedEvent;
use Yiggle\Hive\Catalog\Domain\Event\ProductChangedEvent;
use Yiggle\Hive\Catalog\Domain\Event\ProductCreatedEvent;
use Yiggle\Hive\Catalog\Domain\Event\ProductRemovedEvent;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Every catalogue change in Sulu's activity log, named in the language it was made in.
 *
 * @internal
 */
final readonly class CatalogActivitySubscriber
{
    public function __construct(
        private CatalogActivities $activities,
        private ProductRepositoryInterface $products,
        private CategoryRepositoryInterface $categories,
        private ContentLocalesInterface $locales,
    ) {
    }

    #[AsEventListener]
    public function onProductCreated(ProductCreatedEvent $event): void
    {
        $this->product(CatalogActivity::CREATED, $event->productId, $event->locale);
    }

    #[AsEventListener]
    public function onProductChanged(ProductChangedEvent $event): void
    {
        $this->product(CatalogActivity::MODIFIED, $event->productId, $event->locale);
    }

    #[AsEventListener]
    public function onProductRemoved(ProductRemovedEvent $event): void
    {
        $this->activities->removed(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $event->productId, $event->name, CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT);
    }

    #[AsEventListener]
    public function onCategoryCreated(CategoryCreatedEvent $event): void
    {
        $this->category(CatalogActivity::CREATED, $event->categoryId, $event->locale);
    }

    #[AsEventListener]
    public function onCategoryChanged(CategoryChangedEvent $event): void
    {
        $this->category(CatalogActivity::MODIFIED, $event->categoryId, $event->locale);
    }

    #[AsEventListener]
    public function onCategoryRemoved(CategoryRemovedEvent $event): void
    {
        $this->activities->removed(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $event->categoryId, $event->name, CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT);
    }

    #[AsEventListener]
    public function onSetupChanged(CatalogSetupChanged $event): void
    {
        $this->activities->setup($event->created ? CatalogActivity::CREATED : CatalogActivity::MODIFIED, $event->resourceKey, $event->id, $event->labels, $event->locale);
    }

    #[AsEventListener]
    public function onSetupRemoved(CatalogSetupRemoved $event): void
    {
        $this->activities->removed($event->resourceKey, $event->id, $event->name, CatalogAdminKeys::SETUP_SECURITY_CONTEXT);
    }

    private function product(string $activity, string $id, ?string $locale): void
    {
        $product = $this->products->get($id);
        if ($product !== null) {
            $this->activities->product($activity, $product, $locale ?? $this->locales->all()[0]);
        }
    }

    private function category(string $activity, string $id, ?string $locale): void
    {
        $category = $this->categories->get($id);
        if ($category !== null) {
            $this->activities->category($activity, $category, $locale ?? $this->locales->all()[0]);
        }
    }
}

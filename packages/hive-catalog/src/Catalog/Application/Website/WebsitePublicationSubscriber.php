<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Catalog\Application\Fit\FitProperties;
use Yiggle\Hive\Catalog\Domain\Event\CategoryChangedEvent;
use Yiggle\Hive\Catalog\Domain\Event\CategoryCreatedEvent;
use Yiggle\Hive\Catalog\Domain\Event\CategoryRemovedEvent;
use Yiggle\Hive\Catalog\Domain\Event\ProductChangedEvent;
use Yiggle\Hive\Catalog\Domain\Event\ProductCreatedEvent;
use Yiggle\Hive\Catalog\Domain\Event\ProductRemovedEvent;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Keeps the website's product and category pages, their addresses and their cache, in step with the catalogue.
 *
 * @internal
 */
final readonly class WebsitePublicationSubscriber
{
    public function __construct(
        private WebsitePublicationInterface $website,
        private ProductRepositoryInterface $products,
        private CategoryRepositoryInterface $categories,
        private FitProperties $fits,
    ) {
    }

    #[AsEventListener(event: ProductCreatedEvent::class)]
    #[AsEventListener(event: ProductChangedEvent::class)]
    public function onProduct(ProductCreatedEvent|ProductChangedEvent $event): void
    {
        $product = $this->products->get($event->productId);
        if ($product !== null) {
            $this->website->productChanged($product);
            // The page of what it fits shows it too.
            array_map($this->website->offerChanged(...), $this->fits->namedBy($product));
        }
    }

    #[AsEventListener]
    public function onProductRemoved(ProductRemovedEvent $event): void
    {
        $this->website->productRemoved($event->productId);
    }

    #[AsEventListener(event: CategoryCreatedEvent::class)]
    #[AsEventListener(event: CategoryChangedEvent::class)]
    public function onCategory(CategoryCreatedEvent|CategoryChangedEvent $event): void
    {
        $category = $this->categories->get($event->categoryId);
        if ($category !== null) {
            $this->website->categoryChanged($category);
        }
    }

    #[AsEventListener]
    public function onCategoryRemoved(CategoryRemovedEvent $event): void
    {
        $this->website->categoryRemoved($event->categoryId);
    }
}

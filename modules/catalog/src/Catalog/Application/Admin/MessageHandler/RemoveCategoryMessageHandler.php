<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Activity\CatalogTrashInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveCategoryMessage;
use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Domain\Event\CategoryRemovedEvent;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * A category goes once it has no subcategories and no products: they are moved or emptied first.
 *
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class RemoveCategoryMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private CategoryRepositoryInterface $categories,
        private Placements $placements,
        private CatalogTrashInterface $trash,
    ) {
    }

    public function __invoke(RemoveCategoryMessage $message): void
    {
        $category = $this->categories->get($message->id) ?? throw CatalogItemNotFound::of('category', $message->id);
        if ($this->categories->childrenOf($category) > 0) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.category_has_children');
        }
        if ($this->placements->productsIn($category) !== []) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.category_has_products');
        }
        $this->trash->category($category);
        $this->categories->remove($category);
        $this->events->dispatch(new CategoryRemovedEvent($message->id, $category->getNames()->first()));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\MoveCategoryMessage;
use Yiggle\Hive\Catalog\Application\Category\CategoryDataMapper;
use Yiggle\Hive\Catalog\Domain\Event\CategoryChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class MoveCategoryMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private CategoryRepositoryInterface $categories,
        private CategoryDataMapper $mapper,
    ) {
    }

    public function __invoke(MoveCategoryMessage $message): Category
    {
        $category = $this->categories->get($message->id) ?? throw CatalogItemNotFound::of('category', $message->id);
        $this->mapper->moveTo($category, $message->parentId);
        $this->events->dispatch(new CategoryChangedEvent($category->getId(), $message->locale));
        return $category;
    }
}

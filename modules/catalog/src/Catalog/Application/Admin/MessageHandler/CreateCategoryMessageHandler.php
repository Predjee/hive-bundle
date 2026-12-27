<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateCategoryMessage;
use Yiggle\Hive\Catalog\Application\Category\CategoryDataMapper;
use Yiggle\Hive\Catalog\Domain\Event\CategoryCreatedEvent;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CreateCategoryMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private CategoryRepositoryInterface $categories,
        private CategoryDataMapper $mapper,
    ) {
    }

    public function __invoke(CreateCategoryMessage $message): Category
    {
        $category = $this->mapper->create($message->input, $message->seo, $message->locale, $message->parentId);
        $this->mapper->offerFilters($category, $message->filters);
        $this->categories->add($category);
        $this->events->dispatch(new CategoryCreatedEvent($category->getId(), $message->locale));
        return $category;
    }
}

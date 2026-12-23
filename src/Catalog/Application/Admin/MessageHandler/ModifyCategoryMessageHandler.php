<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivities;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivity;
use Yiggle\Hive\Catalog\Application\Admin\AdminInput;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyCategoryMessage;
use Yiggle\Hive\Catalog\Application\Category\CategoryDataMapper;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ModifyCategoryMessageHandler
{
    public function __construct(
        private CategoryRepositoryInterface $categories,
        private CategoryDataMapper $mapper,
        private WebsitePublicationInterface $website,
        private CatalogActivities $activities,
    ) {
    }

    public function __invoke(ModifyCategoryMessage $message): Category
    {
        $category = $this->categories->get($message->id) ?? throw CatalogItemNotFound::of('category', $message->id);
        $this->mapper->apply($category, AdminInput::of($message->data, $message->locale));
        $this->website->categoryChanged($category);

        $this->activities->category(CatalogActivity::MODIFIED, $category, $message->locale);
        return $category;
    }
}

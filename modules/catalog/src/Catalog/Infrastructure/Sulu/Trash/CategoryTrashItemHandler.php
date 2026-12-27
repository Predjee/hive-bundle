<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Trash;

use Sulu\Bundle\TrashBundle\Application\RestoreConfigurationProvider\RestoreConfiguration;
use Sulu\Bundle\TrashBundle\Application\RestoreConfigurationProvider\RestoreConfigurationProviderInterface;
use Sulu\Bundle\TrashBundle\Application\TrashItemHandler\RestoreTrashItemHandlerInterface;
use Sulu\Bundle\TrashBundle\Application\TrashItemHandler\StoreTrashItemHandlerInterface;
use Sulu\Bundle\TrashBundle\Domain\Model\TrashItemInterface;
use Sulu\Bundle\TrashBundle\Domain\Repository\TrashItemRepositoryInterface;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivities;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Category\CategorySnapshots;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\Model\Category;

/**
 * @internal
 */
final readonly class CategoryTrashItemHandler implements StoreTrashItemHandlerInterface, RestoreTrashItemHandlerInterface, RestoreConfigurationProviderInterface
{
    public function __construct(
        private TrashItemRepositoryInterface $trashItems,
        private CategorySnapshots $snapshots,
        private WebsitePublicationInterface $website,
        private CatalogActivities $activities,
    ) {
    }

    /**
     * @param array<string, mixed> $options
     */
    #[\Override]
    public function store(object $resource, array $options = []): TrashItemInterface
    {
        if (! $resource instanceof Category) {
            throw new \InvalidArgumentException(\sprintf('Only a %s can be stored here.', Category::class));
        }

        return $this->trashItems->create(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $resource->getId(), $resource->getNames()->all(), $this->snapshots->take($resource), null, [], CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT, null, null);
    }

    /**
     * @param array<string, mixed> $restoreFormData
     */
    #[\Override]
    public function restore(TrashItemInterface $trashItem, array $restoreFormData = []): RestoredCatalogItem
    {
        $category = $this->snapshots->restore($trashItem->getRestoreData());
        $this->website->categoryChanged($category);
        $this->activities->restored(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $category->getId(), $category->getNames()->first(), CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT);

        return new RestoredCatalogItem($category->getId());
    }

    #[\Override]
    public function getConfiguration(): RestoreConfiguration
    {
        return new RestoreConfiguration(null, CatalogAdminKeys::CATEGORIES_LIST_VIEW . '.edit', [
            'id' => 'id',
        ]);
    }

    #[\Override]
    public static function getResourceKey(): string
    {
        return CatalogAdminKeys::RESOURCE_KEY_CATEGORIES;
    }
}

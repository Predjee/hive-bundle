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
use Yiggle\Hive\Catalog\Application\Product\ProductRestore;
use Yiggle\Hive\Catalog\Application\Product\ProductSnapshots;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\StockRepositoryInterface;

/**
 * A removed product with its variants, values in every language and categories; restored with the same ids, so pages
 * that show it find it again.
 *
 * @internal
 */
final readonly class ProductTrashItemHandler implements StoreTrashItemHandlerInterface, RestoreTrashItemHandlerInterface, RestoreConfigurationProviderInterface
{
    public function __construct(
        private TrashItemRepositoryInterface $trashItems,
        private ProductSnapshots $snapshots,
        private ProductRestore $restore,
        private CatalogActivities $activities,
        private StockRepositoryInterface $stock,
    ) {
    }

    /**
     * @param array<string, mixed> $options
     */
    #[\Override]
    public function store(object $resource, array $options = []): TrashItemInterface
    {
        if (! $resource instanceof Product) {
            throw new \InvalidArgumentException(\sprintf('Only a %s can be stored here.', Product::class));
        }
        $title = \is_string($options[SuluCatalogTrash::TITLE] ?? null) ? $options[SuluCatalogTrash::TITLE] : $resource->getId();

        return $this->trashItems->create(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $resource->getId(), $title, [
            ...$this->snapshots->take($resource),
            ProductRestore::STOCK => $this->stock->ofProduct($resource->getId()),
        ], null, [], CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT, null, null);
    }

    /**
     * @param array<string, mixed> $restoreFormData
     */
    #[\Override]
    public function restore(TrashItemInterface $trashItem, array $restoreFormData = []): RestoredCatalogItem
    {
        $product = $this->restore->restore($trashItem->getRestoreData());
        $this->activities->restored(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $product->getId(), (string) $trashItem->getResourceTitle(), CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT);

        return new RestoredCatalogItem($product->getId());
    }

    #[\Override]
    public function getConfiguration(): RestoreConfiguration
    {
        return new RestoreConfiguration(null, CatalogAdminKeys::PRODUCTS_LIST_VIEW . '.edit', [
            'id' => 'id',
        ]);
    }

    #[\Override]
    public static function getResourceKey(): string
    {
        return CatalogAdminKeys::RESOURCE_KEY_PRODUCTS;
    }
}

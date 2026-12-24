<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\CatalogUsageInterface;
use Yiggle\Hive\Catalog\Application\Admin\Event\CatalogSetupRemoved;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveProductTypeMessage;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * A product type goes only while it has no products.
 *
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class RemoveProductTypeMessageHandler
{
    public function __construct(
        private EventDispatcherInterface $events,
        private ProductTypeRepositoryInterface $productTypes,
        private CatalogUsageInterface $usage,
    ) {
    }

    public function __invoke(RemoveProductTypeMessage $message): void
    {
        $productType = $this->productTypes->get($message->id) ?? throw CatalogItemNotFound::of('product type', $message->id);
        $count = $this->usage->productsOf($productType);
        if ($count > 0) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.product_type_in_use', [
                '{count}' => $count,
            ]);
        }
        $this->productTypes->remove($productType);
        $this->events->dispatch(new CatalogSetupRemoved(CatalogAdminKeys::RESOURCE_KEY_PRODUCT_TYPES, $productType->getId(), $productType->getLabels()->first()));
    }
}

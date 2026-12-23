<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivities;
use Yiggle\Hive\Catalog\Application\Activity\CatalogTrashInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveProductMessage;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\Repository\CompletenessRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Its variants, values and article numbers go with it.
 *
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class RemoveProductMessageHandler
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private WebsitePublicationInterface $website,
        private CatalogActivities $activities,
        private CatalogTrashInterface $trash,
        private CompletenessRepositoryInterface $completeness,
    ) {
    }

    public function __invoke(RemoveProductMessage $message): void
    {
        $product = $this->products->get($message->id) ?? throw CatalogItemNotFound::of('product', $message->id);
        $title = $this->activities->title($product);
        $this->trash->product($product, $title);
        $this->completeness->removeOf($product);
        $this->products->remove($product);
        $this->website->productRemoved($message->id);
        $this->activities->removed(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $message->id, $title, CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT);
    }
}

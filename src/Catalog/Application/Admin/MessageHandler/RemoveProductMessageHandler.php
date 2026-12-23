<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveProductMessage;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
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
    ) {
    }

    public function __invoke(RemoveProductMessage $message): void
    {
        $this->products->remove($this->products->get($message->id) ?? throw CatalogItemNotFound::of('product', $message->id));
        $this->website->productRemoved($message->id);
    }
}

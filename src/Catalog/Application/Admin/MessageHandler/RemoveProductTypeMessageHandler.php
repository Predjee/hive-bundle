<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Admin\CatalogItemNotFound;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveProductTypeMessage;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class RemoveProductTypeMessageHandler
{
    public function __construct(
        private ProductTypeRepositoryInterface $productTypes,
    ) {
    }

    public function __invoke(RemoveProductTypeMessage $message): void
    {
        $productType = $this->productTypes->get($message->id) ?? throw CatalogItemNotFound::of('product type', $message->id);
        $this->productTypes->remove($productType);
    }
}

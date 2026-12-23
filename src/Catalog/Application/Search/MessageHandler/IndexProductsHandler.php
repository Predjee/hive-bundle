<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Product\Message\ProductsChanged;
use Yiggle\Hive\Catalog\Application\Search\CatalogIndexInterface;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class IndexProductsHandler
{
    public function __construct(
        private CatalogIndexInterface $index,
    ) {
    }

    public function __invoke(ProductsChanged $message): void
    {
        $this->index->index($message->productIds);
    }
}

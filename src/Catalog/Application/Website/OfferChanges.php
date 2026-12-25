<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Catalog\Application\Product\Message\ProductsChanged;

/**
 * @internal
 */
final readonly class OfferChanges implements OfferChangesInterface
{
    public function __construct(
        private WebsitePublicationInterface $website,
        private MessageBusInterface $bus,
    ) {
    }

    #[\Override]
    public function changed(string $productId): void
    {
        $this->website->offerChanged($productId);
        $this->bus->dispatch(new ProductsChanged([$productId]));
    }
}

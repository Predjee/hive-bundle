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
        $this->allChanged([$productId]);
    }

    #[\Override]
    public function allChanged(array $productIds): void
    {
        array_walk($productIds, $this->website->offerChanged(...));
        if ($productIds !== []) {
            $this->bus->dispatch(new ProductsChanged($productIds));
        }
    }
}

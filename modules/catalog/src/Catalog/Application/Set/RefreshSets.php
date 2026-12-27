<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Set;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Catalog\Application\Website\OfferChangesInterface;
use Yiggle\Hive\Catalog\Domain\Event\StockChangedEvent;
use Yiggle\Hive\Catalog\Domain\Repository\SetPartRepositoryInterface;

/**
 * The page of a set says whether it can be ordered, which changes with its parts.
 *
 * @internal
 */
#[AsEventListener]
final readonly class RefreshSets
{
    public function __construct(
        private SetPartRepositoryInterface $parts,
        private OfferChangesInterface $offers,
    ) {
    }

    public function __invoke(StockChangedEvent $event): void
    {
        foreach (array_unique($this->parts->setsWith([$event->itemId])) as $productId) {
            $this->offers->changed($productId);
        }
    }
}

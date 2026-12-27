<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Infrastructure\Scheduler;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Picking\Application\Cleanup\CleanUpPicking;
use Yiggle\Hive\Picking\Domain\Repository\PickRoundRepositoryInterface;
use Yiggle\Hive\Picking\Domain\Repository\ShelfPlaceRepositoryInterface;

/**
 * Removes rounds that are done for a while, and the places of products that are gone for good.
 *
 * @internal
 */
#[AsMessageHandler]
final readonly class CleanUpPickingHandler
{
    public function __construct(
        private PickRoundRepositoryInterface $rounds,
        private ShelfPlaceRepositoryInterface $places,
        private ProductDirectoryInterface $products,
        private ClockInterface $clock,
        #[Autowire(param: 'yiggle_hive.picking.keep_days')]
        private int $days,
    ) {
    }

    public function __invoke(CleanUpPicking $message): void
    {
        $this->rounds->removeFinishedBefore($this->clock->now()->modify(\sprintf('-%d days', $this->days)));
        // What is kept is read first, so a product added meanwhile is never taken for a removed one.
        $this->places->removeOf($this->products->goneForGood($this->places->productIds()));
    }
}

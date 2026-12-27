<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Activity;

use Sulu\Bundle\ActivityBundle\Application\Collector\DomainEventCollectorInterface;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivity;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivityLogInterface;

/**
 * @internal
 */
final readonly class SuluCatalogActivityLog implements CatalogActivityLogInterface
{
    public function __construct(
        private DomainEventCollectorInterface $events,
    ) {
    }

    #[\Override]
    public function record(CatalogActivity $activity): void
    {
        $this->events->collect(new CatalogActivityEvent($activity));
    }
}

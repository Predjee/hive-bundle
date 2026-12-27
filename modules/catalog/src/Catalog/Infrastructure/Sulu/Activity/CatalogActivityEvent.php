<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Activity;

use Sulu\Bundle\ActivityBundle\Domain\Event\DomainEvent;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivity;

/**
 * Every catalogue activity as Sulu's activity log shows it; the activity names its kind and resource.
 *
 * @internal
 */
final class CatalogActivityEvent extends DomainEvent
{
    public function __construct(
        private readonly CatalogActivity $activity,
    ) {
        parent::__construct();
    }

    public function getEventType(): string
    {
        return $this->activity->event;
    }

    public function getResourceKey(): string
    {
        return $this->activity->resourceKey;
    }

    public function getResourceId(): string
    {
        return $this->activity->id;
    }

    public function getResourceTitle(): string
    {
        return $this->activity->title;
    }

    public function getResourceSecurityContext(): string
    {
        return $this->activity->securityContext;
    }
}

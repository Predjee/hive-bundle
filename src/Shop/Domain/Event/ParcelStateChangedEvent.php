<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Event;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Domain\ParcelState;

/**
 * A carrier told where a parcel is.
 *
 * @api
 */
final readonly class ParcelStateChangedEvent
{
    /**
     * @internal the shop dispatches it
     */
    public function __construct(
        public OrderInterface $order,
        public ParcelState $state,
        public \DateTimeImmutable $changedAt,
        public ?string $trackingUrl = null,
    ) {
    }
}

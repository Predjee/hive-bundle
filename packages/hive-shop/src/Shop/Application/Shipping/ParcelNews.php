<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Shop\Domain\Event\ParcelStateChangedEvent;
use Yiggle\Hive\Shop\Domain\ParcelState;
use Yiggle\Hive\Shop\Domain\Repository\ParcelLabelRepositoryInterface;

/**
 * @internal
 */
final readonly class ParcelNews implements ParcelNewsInterface
{
    public function __construct(
        private ParcelLabelRepositoryInterface $labels,
        private EventDispatcherInterface $events,
    ) {
    }

    #[\Override]
    public function tell(string $service, string $reference, ParcelState $state, \DateTimeImmutable $at): bool
    {
        $label = $this->labels->known($service, $reference);
        if ($label?->moveTo($state, $at) === true) {
            $this->labels->save($label);
            $this->events->dispatch(new ParcelStateChangedEvent($label->getParcel()->getOrder(), $state, $at, $label->getParcel()->getTrackingUrl()));
        }

        return $label !== null;
    }
}

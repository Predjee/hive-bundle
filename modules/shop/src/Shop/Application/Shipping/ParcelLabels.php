<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Domain\Model\Parcel;
use Yiggle\Hive\Shop\Domain\Model\ParcelLabel;
use Yiggle\Hive\Shop\Domain\Repository\ParcelLabelRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ParcelRepositoryInterface;
use Yiggle\Hive\Shop\Domain\ShippingLabel;

/**
 * The labels of what went out.
 *
 * @internal
 */
final readonly class ParcelLabels
{
    public function __construct(
        private ParcelLabelRepositoryInterface $labels,
        private ParcelRepositoryInterface $parcels,
        private ShippingServices $services,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * With the parcel that just went.
     */
    public function keep(OrderInterface $order, string $service, ShippingLabel $label): void
    {
        $parcel = $this->lastParcel($order);
        if ($parcel !== null) {
            $this->labels->save(new ParcelLabel($parcel, $service, $label, $this->clock->now()));
        }
    }

    public function last(OrderInterface $order): ?ParcelLabel
    {
        $parcel = $this->lastParcel($order);

        return $parcel === null ? null : $this->labels->ofParcels([$parcel])[$parcel->getId()] ?? null;
    }

    /**
     * Before a parcel is taken back: the carrier need not come for it. A service that does not answer is no reason to keep it.
     */
    public function cancel(Parcel $parcel): void
    {
        $label = $this->labels->ofParcels([$parcel])[$parcel->getId()] ?? null;
        if ($label === null) {
            return;
        }
        $this->labels->remove($label);
        try {
            $this->services->named($label->getService())?->cancel($label->getReference());
        } catch (ShippingFailed $failed) {
            $this->logger->warning('A label could not be cancelled: {reason}', [
                'reason' => $failed->reason(),
                'exception' => $failed,
            ]);
        }
    }

    private function lastParcel(OrderInterface $order): ?Parcel
    {
        $parcels = $this->parcels->ofSubmission($order->getSubmission()->getUuid());

        return $parcels[array_key_last($parcels) ?? 0] ?? null;
    }
}

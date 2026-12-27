<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Model\Parcel;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ParcelLabelRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ParcelRepositoryInterface;

/**
 * @internal
 */
final readonly class Deliveries implements DeliveriesInterface
{
    public function __construct(
        private FulfilmentRepositoryInterface $fulfilments,
        private ParcelRepositoryInterface $parcels,
        private ParcelLabelRepositoryInterface $labels,
    ) {
    }

    #[\Override]
    public function ofSubmissions(array $submissionUuids): array
    {
        $parcels = $this->parcels->ofSubmissions($submissionUuids);
        $labels = $this->labels->ofParcels(array_merge(...array_values($parcels)));

        return array_map(static fn (Fulfilment $fulfilment): Delivery => new Delivery($fulfilment->getState(), $fulfilment->getTrackingUrl(), array_map(static fn (Parcel $parcel): SentParcel => SentParcel::of($parcel, $labels[$parcel->getId()] ?? null), $parcels[$fulfilment->getSubmissionUuid()] ?? [])), $this->fulfilments->ofSubmissions($submissionUuids));
    }
}

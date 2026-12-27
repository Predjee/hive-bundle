<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ParcelRepositoryInterface;

/**
 * @internal
 */
final readonly class Deliveries implements DeliveriesInterface
{
    public function __construct(
        private FulfilmentRepositoryInterface $fulfilments,
        private ParcelRepositoryInterface $parcels,
    ) {
    }

    #[\Override]
    public function ofSubmissions(array $submissionUuids): array
    {
        $parcels = $this->parcels->ofSubmissions($submissionUuids);

        return array_map(static fn (Fulfilment $fulfilment): Delivery => new Delivery($fulfilment->getState(), $fulfilment->getTrackingUrl(), array_map(SentParcel::of(...), $parcels[$fulfilment->getSubmissionUuid()] ?? [])), $this->fulfilments->ofSubmissions($submissionUuids));
    }
}

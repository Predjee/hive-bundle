<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shop\Domain\Model\Parcel;
use Yiggle\Hive\Shop\Domain\Model\ParcelLabel;

/**
 * @internal
 */
interface ParcelLabelRepositoryInterface
{
    /**
     * @param list<Parcel> $parcels
     *
     * @return array<string, ParcelLabel> by parcel
     */
    public function ofParcels(array $parcels): array;

    public function known(string $service, string $reference): ?ParcelLabel;

    public function save(ParcelLabel $label): void;

    public function remove(ParcelLabel $label): void;
}

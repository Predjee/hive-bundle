<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shop\Domain\Model\Parcel;

/**
 * @internal
 */
interface ParcelRepositoryInterface
{
    /**
     * @return list<Parcel> the first one sent first
     */
    public function ofSubmission(string $submissionUuid): array;

    /**
     * @param list<string> $submissionUuids
     *
     * @return array<string, non-empty-list<Parcel>> by submission, the first one sent first
     */
    public function ofSubmissions(array $submissionUuids): array;

    public function add(Parcel $parcel): void;

    public function remove(Parcel $parcel): void;
}

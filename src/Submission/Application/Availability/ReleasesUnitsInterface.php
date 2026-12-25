<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Availability;

use Yiggle\Hive\Submission\Domain\Model\ItemReference;

/**
 * An availability that can give back some units of an item, for when part of an order is refunded. One that does not
 * implement it releases everything the submission holds.
 *
 * @api
 */
interface ReleasesUnitsInterface extends AvailabilityInterface
{
    /**
     * Never more than the submission still holds of the item; what is left stays confirmed.
     */
    public function releaseUnits(ItemReference $item, int $quantity, string $submissionUuid): void;
}

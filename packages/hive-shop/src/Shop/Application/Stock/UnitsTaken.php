<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock;

use Yiggle\Hive\Catalog\Application\Set\SetPartsInterface;
use Yiggle\Hive\Submission\Domain\Model\ReservationState;
use Yiggle\Hive\Submission\Domain\Repository\ReservationRepositoryInterface;

/**
 * What an order took from the stock, the parts of a set for themselves.
 *
 * @internal
 */
final readonly class UnitsTaken
{
    public function __construct(
        private ReservationRepositoryInterface $reservations,
        private SetPartsInterface $sets,
    ) {
    }

    /**
     * @return array<string, int> units by item id
     */
    public function by(string $submissionUuid): array
    {
        $taken = [];
        foreach ($this->reservations->forSubmission($submissionUuid) as $reservation) {
            $itemId = ShopAvailability::itemId($reservation->getItem());
            if ($itemId !== null && $reservation->getState() === ReservationState::Confirmed) {
                $taken[$itemId] = $reservation->getQuantity() - $reservation->getOverLimit();
            }
        }

        return $this->sets->withParts($taken);
    }
}

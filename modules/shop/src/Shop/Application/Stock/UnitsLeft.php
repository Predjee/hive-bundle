<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Catalog\Application\Set\SetPartsInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;
use Yiggle\Hive\Submission\Domain\Repository\ReservationRepositoryInterface;

/**
 * What nobody else is paying for, on its own or in a set.
 *
 * @internal
 */
final readonly class UnitsLeft
{
    public function __construct(
        private StockInterface $stock,
        private ReservationRepositoryInterface $reservations,
        private SetPartsInterface $sets,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param list<string> $itemIds
     * @param string|null  $ownOrder a submission whose own units are not held from it
     *
     * @return array<string, int> by item, of those whose stock is counted
     */
    public function of(array $itemIds, ?string $ownOrder = null): array
    {
        $sets = $this->sets->of($itemIds);
        $plain = array_diff($itemIds, array_map(strval(...), array_keys($sets)));
        $asked = array_values(array_unique([...$plain, ...array_map(strval(...), array_keys(array_replace([], ...array_values($sets))))]));
        $onHand = $this->stock->onHandOf($asked);
        $waiting = $onHand === [] ? [] : $this->waiting($ownOrder);
        $left = [];
        foreach ($onHand as $itemId => $units) {
            $left[$itemId] = max(0, $units - ($waiting[$itemId] ?? 0));
        }

        return array_intersect_key($left, array_flip($plain)) + ($sets === [] ? [] : $this->sets->enoughFor($sets, $left));
    }

    /**
     * While the item is held for this submission.
     *
     * @param int $onHand counted just now
     */
    public function whileHeld(string $itemId, string $submissionUuid, int $onHand): int
    {
        return $this->sets->of([$itemId]) === []
            ? max(0, $onHand - ($this->waiting($submissionUuid)[$itemId] ?? 0))
            : min($onHand, $this->of([$itemId], $submissionUuid)[$itemId] ?? $onHand);
    }

    /**
     * @return array<string, int> units by item, those in sets with the parts
     */
    private function waiting(?string $ownOrder): array
    {
        $now = $this->clock->now();
        $byReference = $this->reservations->waitingByItem(ShopAvailability::PREFIX, $now);
        foreach ($byReference === [] || $ownOrder === null ? [] : $this->reservations->forSubmission($ownOrder, ShopAvailability::PREFIX) as $own) {
            $byReference[$own->getItem()->value] = ($byReference[$own->getItem()->value] ?? 0) - ($own->isWaitingAt($now) ? $own->getQuantity() : 0);
        }
        $byItem = [];
        foreach ($byReference as $reference => $units) {
            $byItem[(string) ShopAvailability::itemId(new ItemReference($reference))] = $units;
        }

        return $this->sets->withParts($byItem);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Price;

/**
 * The groups whose prices count for who is looking: their own, or those of the customer an editor orders for.
 *
 * @internal
 */
final readonly class VisitorGroups
{
    public function __construct(
        private BuyerGroupsInterface $groups,
        private AssistedBuyerInterface $assisted,
    ) {
    }

    /**
     * @return list<string>
     */
    public function ids(): array
    {
        return $this->assisted->isOrderedFor() ? array_values(array_filter([$this->assisted->group()])) : $this->groups->ofVisitor();
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Yiggle\Hive\Shop\Application\Price\Agreements;
use Yiggle\Hive\Shop\Application\Price\AssistedBuyerInterface;
use Yiggle\Hive\Shop\Application\Price\BuyerGroupsInterface;
use Yiggle\Hive\Shop\Application\Promotion\Promotions;

/**
 * An editor who enters an order chooses whose prices count.
 *
 * @internal
 */
final readonly class AssistedPrices
{
    public function __construct(
        private AssistedBuyerInterface $buyer,
        private BuyerGroupsInterface $groups,
        private Agreements $agreements,
        private Promotions $promotions,
    ) {
    }

    /**
     * @return array{groups: array<string, string>, group: string|null} no groups for a visitor, and while everybody pays the same
     */
    public function choice(): array
    {
        $matters = $this->buyer->isOrderedFor() && ($this->agreements->differPerVisitor() || $this->promotions->differPerVisitor());

        return [
            'groups' => $matters ? $this->groups->names() : [],
            'group' => $matters ? $this->buyer->group() : null,
        ];
    }

    /**
     * Nothing for a visitor, or a group that does not exist.
     */
    public function choose(string $groupId): void
    {
        if ($this->buyer->isOrderedFor() && ($groupId === '' || isset($this->groups->names()[$groupId]))) {
            $this->buyer->choose($groupId === '' ? null : $groupId);
        }
    }
}

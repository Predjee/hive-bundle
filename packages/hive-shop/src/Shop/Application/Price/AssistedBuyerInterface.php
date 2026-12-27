<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Price;

/**
 * The customer an editor enters an order for.
 *
 * @internal
 */
interface AssistedBuyerInterface
{
    /**
     * False for a visitor, who orders for themselves.
     */
    public function isOrderedFor(): bool;

    /**
     * The group whose prices the editor chose; null for everybody's.
     */
    public function group(): ?string;

    public function choose(?string $groupId): void;
}

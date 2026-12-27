<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

/**
 * Where products stand: shown, complete, in stock, with changes that are not live. Null is either.
 *
 * @internal
 */
final readonly class ProductStanding
{
    public function __construct(
        public ?bool $enabled = null,
        public ?bool $complete = null,
        public ?StockStanding $stock = null,
        public bool $hasDraft = false,
    ) {
    }

    /**
     * What the other says too.
     */
    public function and(self $other): self
    {
        return new self($other->enabled ?? $this->enabled, $other->complete ?? $this->complete, $other->stock ?? $this->stock, $other->hasDraft || $this->hasDraft);
    }
}

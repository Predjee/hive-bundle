<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;

/**
 * A line of an order of which some units still have to go out.
 *
 * @internal
 */
final readonly class GoodsLeft
{
    public function __construct(
        public OrderLineInterface $line,
        public int $units,
    ) {
    }

    public function id(): int
    {
        return (int) $this->line->getId();
    }

    public function text(): string
    {
        return $this->units > 1 ? $this->units . ' × ' . $this->line->getLabel() : $this->line->getLabel();
    }
}

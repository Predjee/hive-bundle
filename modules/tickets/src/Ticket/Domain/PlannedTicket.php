<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;

/**
 * A ticket somebody is to get.
 *
 * @internal
 */
final readonly class PlannedTicket
{
    /**
     * @param list<Kind>  $kinds
     * @param string|null $label what it is, in words
     */
    public function __construct(
        public Occasion $occasion,
        public array $kinds,
        public ?string $holder = null,
        public ?string $label = null,
        public ?TimeSlot $slot = null,
    ) {
    }

    public function worthMinor(): int
    {
        return array_sum(array_map(fn (Kind $kind): int => $kind->priceAt($this->slot), $this->kinds));
    }
}

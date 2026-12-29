<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Door;

/**
 * Which tickets a door asks for.
 *
 * @internal
 */
final readonly class DoorPage
{
    /**
     * @param string                  $after the last id of the page before, empty for the first
     * @param \DateTimeImmutable|null $since only what changed from then on, on whatever day it is for
     */
    public function __construct(
        public string $occasionId,
        public \DateTimeImmutable $dayStarts,
        public \DateTimeImmutable $dayEnds,
        public string $after = '',
        public ?\DateTimeImmutable $since = null,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Door;

/**
 * What a phone says about somebody who came.
 *
 * @internal
 */
final readonly class ClaimedVisit
{
    /**
     * @param \DateTimeImmutable|null $at when, for a phone that could not say so at once
     */
    public function __construct(
        public ?\DateTimeImmutable $at,
        public ?int $by,
        public ?string $id = null,
        public bool $anyway = false,
        public bool $out = false,
    ) {
    }
}

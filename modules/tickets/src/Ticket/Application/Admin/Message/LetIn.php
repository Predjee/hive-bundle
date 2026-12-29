<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * Somebody shows a ticket.
 *
 * @internal
 */
final readonly class LetIn
{
    public function __construct(
        public string $formUuid,
        public string $shown,
        public ?\DateTimeImmutable $at,
        public ?int $by,
    ) {
    }
}

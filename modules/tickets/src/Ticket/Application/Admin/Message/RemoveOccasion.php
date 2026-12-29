<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * With its kinds, parts and times. Not one that somebody has a ticket for.
 *
 * @internal
 */
final readonly class RemoveOccasion
{
    public function __construct(
        public string $id,
    ) {
    }
}

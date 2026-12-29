<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * How many can come at that time.
 *
 * @internal
 */
final readonly class ChangeTime
{
    public function __construct(
        public string $slotId,
        public ?int $places,
    ) {
    }
}

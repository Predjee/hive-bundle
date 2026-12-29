<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

use Yiggle\Hive\Ticket\Application\Admin\TimeInput;

/**
 * How many can come at that time, what it costs more, and when it is.
 *
 * @internal
 */
final readonly class ChangeTime
{
    public function __construct(
        public string $slotId,
        public TimeInput $input,
    ) {
    }
}

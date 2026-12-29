<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

use Yiggle\Hive\Ticket\Application\Admin\GateInput;

/**
 * Makes a door, or changes one.
 *
 * @internal
 */
final readonly class SaveGate
{
    public function __construct(
        public string $occasionId,
        public ?string $id,
        public GateInput $input,
    ) {
    }
}

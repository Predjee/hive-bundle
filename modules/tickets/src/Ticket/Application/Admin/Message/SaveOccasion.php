<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

use Yiggle\Hive\Ticket\Application\Admin\OccasionInput;

/**
 * An event as it is on the screen, a new one without an id.
 *
 * @internal
 */
final readonly class SaveOccasion
{
    public function __construct(
        public ?string $id,
        public OccasionInput $input,
    ) {
    }
}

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
    /**
     * @param string $copyOf the event a new one is a copy of, empty when it is not
     */
    public function __construct(
        public ?string $id,
        public OccasionInput $input,
        public string $copyOf = '',
    ) {
    }
}

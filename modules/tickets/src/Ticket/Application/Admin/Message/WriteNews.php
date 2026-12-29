<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

use Yiggle\Hive\Ticket\Application\Admin\NewsInput;

/**
 * Tells everybody with a ticket something, and calls it off when the news says so.
 *
 * @internal
 */
final readonly class WriteNews
{
    public function __construct(
        public string $occasionId,
        public NewsInput $input,
    ) {
    }
}

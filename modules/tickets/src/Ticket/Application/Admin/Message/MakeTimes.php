<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

use Yiggle\Hive\Ticket\Application\Admin\TimesInput;

/**
 * Times for every day of a period, one after the other.
 *
 * @internal
 */
final readonly class MakeTimes
{
    public function __construct(
        public string $occasionId,
        public TimesInput $input,
    ) {
    }
}

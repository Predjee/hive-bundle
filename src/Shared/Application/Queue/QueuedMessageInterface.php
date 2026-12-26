<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Queue;

/**
 * Work on the queue that says what it does, so an administrator knows what failed.
 *
 * @api
 */
interface QueuedMessageInterface
{
    /**
     * Translation key in the `admin` domain, such as "Confirmation after registration".
     */
    public function label(): string;
}

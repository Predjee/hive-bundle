<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * One phone, such as one that was lost.
 *
 * @internal
 */
final readonly class DisconnectPhone
{
    public function __construct(
        public string $gateId,
        public string $phoneId,
    ) {
    }
}

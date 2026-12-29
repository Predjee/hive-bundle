<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * With the phones at it.
 *
 * @internal
 */
final readonly class RemoveGate
{
    public function __construct(
        public string $id,
    ) {
    }
}

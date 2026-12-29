<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * The link that was given out opens nothing any more; phones that are connected stay.
 *
 * @internal
 */
final readonly class RenewGateLink
{
    public function __construct(
        public string $id,
    ) {
    }
}

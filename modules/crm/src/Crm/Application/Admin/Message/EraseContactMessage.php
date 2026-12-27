<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin\Message;

/**
 * The handler returns what could not go.
 *
 * @internal
 */
final readonly class EraseContactMessage
{
    public function __construct(
        public string $contactId,
    ) {
    }
}

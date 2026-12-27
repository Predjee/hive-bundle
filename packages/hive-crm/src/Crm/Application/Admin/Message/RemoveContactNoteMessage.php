<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin\Message;

/**
 * @internal
 */
final readonly class RemoveContactNoteMessage
{
    public function __construct(
        public string $id,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin\Message;

/**
 * @internal
 */
final readonly class ChangeContactNoteMessage
{
    public function __construct(
        public string $id,
        public string $text,
        public ?\DateTimeImmutable $dueOn,
        public bool $done,
        public ?int $assignedTo = null,
    ) {
    }
}

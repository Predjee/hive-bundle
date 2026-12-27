<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin\Message;

/**
 * @internal
 */
final readonly class AddContactNoteMessage
{
    public function __construct(
        public string $contactId,
        public string $text,
        public ?\DateTimeImmutable $dueOn,
        public ?int $assignedTo = null,
    ) {
    }
}

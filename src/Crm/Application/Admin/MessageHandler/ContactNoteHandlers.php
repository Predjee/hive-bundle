<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin\MessageHandler;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Crm\Application\Admin\Message\AddContactNoteMessage;
use Yiggle\Hive\Crm\Application\Admin\Message\ChangeContactNoteMessage;
use Yiggle\Hive\Crm\Application\Admin\Message\RemoveContactNoteMessage;
use Yiggle\Hive\Crm\Domain\Model\ContactNote;
use Yiggle\Hive\Crm\Domain\Repository\ContactNoteRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;

/**
 * @internal
 */
final readonly class ContactNoteHandlers
{
    public function __construct(
        private ContactNoteRepositoryInterface $notes,
        private EditorsInterface $editors,
        private ClockInterface $clock,
    ) {
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function add(AddContactNoteMessage $message): void
    {
        $note = new ContactNote($message->contactId, $message->text, $this->editors->current(), $this->clock->now());
        $note->followUp($message->dueOn, $message->assignedTo);
        $this->notes->add($note);
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function change(ChangeContactNoteMessage $message): void
    {
        $note = $this->notes->find($message->id);
        if ($note === null) {
            return;
        }
        $note->write($message->text);
        $note->followUp($message->dueOn, $message->assignedTo);
        $note->finish($message->done ? $this->clock->now() : null);
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function remove(RemoveContactNoteMessage $message): void
    {
        $note = $this->notes->find($message->id);
        $note === null || $this->notes->remove($note);
    }
}

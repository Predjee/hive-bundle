<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Crm\Application\Admin\Message\CreateContactGroupMessage;
use Yiggle\Hive\Crm\Application\Admin\Message\ModifyContactGroupMessage;
use Yiggle\Hive\Crm\Application\Admin\Message\RemoveContactGroupMessage;
use Yiggle\Hive\Crm\Domain\Model\ContactGroup;
use Yiggle\Hive\Crm\Domain\Repository\ContactGroupRepositoryInterface;

/**
 * Null when the group is gone.
 *
 * @internal
 */
final readonly class ContactGroupHandlers
{
    public function __construct(
        private ContactGroupRepositoryInterface $groups,
    ) {
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function create(CreateContactGroupMessage $message): ContactGroup
    {
        $group = new ContactGroup($message->name, $message->conditions);
        $this->groups->add($group);

        return $group;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function modify(ModifyContactGroupMessage $message): ?ContactGroup
    {
        $group = $this->groups->get($message->id);
        $group?->change($message->name, $message->conditions);

        return $group;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function remove(RemoveContactGroupMessage $message): ?ContactGroup
    {
        $group = $this->groups->get($message->id);
        $group === null || $this->groups->remove($group);

        return $group;
    }
}

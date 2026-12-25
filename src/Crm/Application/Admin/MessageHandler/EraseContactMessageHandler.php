<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Crm\Application\Admin\Message\EraseContactMessage;
use Yiggle\Hive\Crm\Application\Forgetting\Erased;
use Yiggle\Hive\Crm\Application\Forgetting\PersonalDataOfContact;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class EraseContactMessageHandler
{
    public function __construct(
        private PersonalDataOfContact $personalData,
    ) {
    }

    public function __invoke(EraseContactMessage $message): Erased
    {
        return $this->personalData->erase($message->contactId);
    }
}

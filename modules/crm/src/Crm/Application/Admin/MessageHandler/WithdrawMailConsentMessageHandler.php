<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Crm\Application\Admin\Message\WithdrawMailConsentMessage;
use Yiggle\Hive\Crm\Application\Consent\MailConsents;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class WithdrawMailConsentMessageHandler
{
    public function __construct(
        private MailConsents $consents,
    ) {
    }

    public function __invoke(WithdrawMailConsentMessage $message): void
    {
        $this->consents->withdrawOf($message->contactId);
    }
}

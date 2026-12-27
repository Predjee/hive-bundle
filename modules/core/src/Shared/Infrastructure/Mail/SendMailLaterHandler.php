<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Mail;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Shared\Application\Mail\Message\SendMailLater;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class SendMailLaterHandler
{
    public function __construct(
        private HiveMailer $mailer,
    ) {
    }

    public function __invoke(SendMailLater $message): void
    {
        $this->mailer->sendNow($message->mail, $message->envelope);
    }
}

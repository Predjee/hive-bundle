<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Mail\Message;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mime\RawMessage;
use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;

/**
 * A mail the mail server did not take while somebody was waiting for the page. Route it to the queue, which tries it again.
 *
 * @api the class a host routes
 */
final readonly class SendMailLater implements QueuedMessageInterface
{
    /**
     * @internal
     */
    public function __construct(
        public RawMessage $mail,
        public ?Envelope $envelope = null,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.mail_later';
    }
}

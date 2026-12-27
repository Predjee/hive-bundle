<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Mail;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Header\MailboxListHeader;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\RawMessage;
use Yiggle\Hive\Shared\Application\Mail\MailVolumeInterface;

/**
 * Every mail of the bundle goes through here, so it takes the bundle's own transport and is counted; the site's own
 * mails keep the mailer as it is.
 *
 * @internal
 */
final readonly class HiveMailer implements MailerInterface
{
    public const string TRANSPORT_PARAMETER = 'yiggle_hive.mail.transport';

    private const string TRANSPORT_HEADER = 'X-Transport';

    public function __construct(
        private MailerInterface $mailer,
        private MailVolumeInterface $volume,
        #[Autowire(param: self::TRANSPORT_PARAMETER)]
        private ?string $transport = null,
        private ?SecondChance $secondChance = null,
    ) {
    }

    #[\Override]
    public function send(RawMessage $message, ?Envelope $envelope = null): void
    {
        if ($this->transport !== null && $message instanceof Message && ! $message->getHeaders()->has(self::TRANSPORT_HEADER)) {
            $message->getHeaders()->addTextHeader(self::TRANSPORT_HEADER, $this->transport);
        }

        try {
            $this->sendNow($message, $envelope);
        } catch (TransportExceptionInterface $refused) {
            $this->secondChance === null ? throw $refused : $this->secondChance->take($message, $envelope, $refused);
        }
    }

    /**
     * @throws TransportExceptionInterface
     */
    public function sendNow(RawMessage $message, ?Envelope $envelope): void
    {
        $this->mailer->send($message, $envelope);
        $this->volume->record($this->recipients($message, $envelope));
    }

    private function recipients(RawMessage $message, ?Envelope $envelope): int
    {
        if ($envelope instanceof Envelope) {
            return \count($envelope->getRecipients());
        }

        if (! $message instanceof Message) {
            return 1;
        }

        $headers = $message->getHeaders();
        $count = 0;
        foreach (['To', 'Cc', 'Bcc'] as $name) {
            $header = $headers->get($name);
            $count += $header instanceof MailboxListHeader ? \count($header->getAddresses()) : 0;
        }

        return max(1, $count);
    }
}

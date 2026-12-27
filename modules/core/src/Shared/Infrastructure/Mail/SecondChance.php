<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Mail;

use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Mime\BodyRendererInterface;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\RawMessage;
use Yiggle\Hive\Shared\Application\Mail\Message\SendMailLater;

/**
 * A mail server that is away for a minute may not turn a saved order into an error page. During a request its mail goes to the queue; the queue
 * itself tries again on its own.
 *
 * @internal
 */
final readonly class SecondChance
{
    public function __construct(
        private RequestStack $requests,
        private BodyRendererInterface $renderer,
        private MessageBusInterface $bus,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @throws TransportExceptionInterface when nobody waits for a page, or the queue does not take it either
     */
    public function take(RawMessage $mail, ?Envelope $envelope, TransportExceptionInterface $refused): void
    {
        if ($this->requests->getMainRequest() === null) {
            throw $refused;
        }
        if ($mail instanceof Message) {
            // The queue keeps the finished text, not the objects the template reads.
            $this->renderer->render($mail);
        }
        try {
            $this->bus->dispatch(new SendMailLater($mail, $envelope));
        } catch (ExceptionInterface) {
            throw $refused;
        }
        $this->logger->warning('The mail server did not take a mail; it is tried again from the queue.', [
            'exception' => $refused,
        ]);
    }
}

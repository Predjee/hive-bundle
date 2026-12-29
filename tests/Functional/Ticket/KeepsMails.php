<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mime\Email;

/**
 * Every mail of a test, where the logger of Symfony forgets those of the request before in one version and keeps them in another.
 */
trait KeepsMails
{
    /**
     * @var list<Email>
     */
    protected array $mails = [];

    protected function keepMails(): void
    {
        $events = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $events->addListener(MessageEvent::class, function (MessageEvent $event): void {
            $mail = $event->getMessage();
            if ($mail instanceof Email && ! $event->isQueued()) {
                $this->mails[] = $mail;
            }
        }, -1000);
    }
}

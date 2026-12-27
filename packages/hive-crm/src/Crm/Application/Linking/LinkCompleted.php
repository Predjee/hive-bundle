<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Crm\Application\Linking\Message\LinkContact;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCompletedEvent;

/**
 * Once it is completed, so somebody who left the payment page does not become a contact.
 *
 * @internal
 */
#[AsEventListener]
final readonly class LinkCompleted
{
    public function __construct(
        private MessageBusInterface $bus,
    ) {
    }

    public function __invoke(SubmissionCompletedEvent $event): void
    {
        $this->bus->dispatch(new LinkContact($event->submission->getUuid()));
    }
}

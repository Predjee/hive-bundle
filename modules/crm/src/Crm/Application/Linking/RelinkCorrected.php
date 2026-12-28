<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Crm\Application\Linking\Message\RelinkContact;
use Yiggle\Hive\Submission\Domain\Event\SubmissionEmailCorrectedEvent;

/**
 * @internal
 */
#[AsEventListener]
final readonly class RelinkCorrected
{
    public function __construct(
        private MessageBusInterface $bus,
    ) {
    }

    public function __invoke(SubmissionEmailCorrectedEvent $event): void
    {
        $this->bus->dispatch(new RelinkContact($event->submission->getUuid(), $event->previous));
    }
}

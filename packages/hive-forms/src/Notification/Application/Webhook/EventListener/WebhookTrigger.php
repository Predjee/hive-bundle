<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Webhook\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Webhook\WebhookEvent;
use Yiggle\Hive\Notification\Application\Webhook\Message\SendWebhook;
use Yiggle\Hive\Notification\Application\Webhook\Port\WebhooksInterface;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCancelledEvent;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCompletedEvent;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCreatedEvent;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * One message per webhook, so a slow receiver never delays the visitor or another webhook.
 *
 * @internal
 */
final readonly class WebhookTrigger implements WebhooksInterface
{
    public function __construct(
        private MessageBusInterface $bus,
    ) {
    }

    #[AsEventListener]
    public function onCreated(SubmissionCreatedEvent $event): void
    {
        $this->queue($event->form, $event->submission, WebhookEvent::Created);
    }

    #[AsEventListener]
    public function onCompleted(SubmissionCompletedEvent $event): void
    {
        $this->queue($event->form, $event->submission, WebhookEvent::Completed);
    }

    #[AsEventListener]
    public function onCancelled(SubmissionCancelledEvent $event): void
    {
        $this->queue($event->form, $event->submission, WebhookEvent::Cancelled);
    }

    #[\Override]
    public function queue(FormInterface $form, SubmissionInterface $submission, WebhookEvent $event, ?string $occurrence = null): void
    {
        foreach ($form->getWebhooks() as $webhook) {
            if ($webhook->listensTo($event)) {
                $this->bus->dispatch(new SendWebhook($submission->getUuid(), $webhook->id, $event->value, $occurrence));
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Form\Domain\Webhook\WebhookEvent;
use Yiggle\Hive\Notification\Application\Webhook\Port\OfferedWebhookEventsInterface;
use Yiggle\Hive\Notification\Application\Webhook\Port\WebhooksInterface;
use Yiggle\Hive\Shop\Domain\Event\OrderFulfilmentChangedEvent;
use Yiggle\Hive\Shop\Domain\Event\OrderParcelSentEvent;
use Yiggle\Hive\Shop\Domain\Event\OrderWithdrawnEvent;

/**
 * @internal
 */
final readonly class ShopWebhooks implements OfferedWebhookEventsInterface
{
    public function __construct(
        private WebhooksInterface $webhooks,
    ) {
    }

    #[\Override]
    public function webhookEvents(): array
    {
        return [WebhookEvent::FulfilmentChanged, WebhookEvent::Withdrawn];
    }

    #[AsEventListener]
    public function moved(OrderFulfilmentChangedEvent $event): void
    {
        $submission = $event->order->getSubmission();
        $this->webhooks->queue($submission->getForm(), $submission, WebhookEvent::FulfilmentChanged, (string) $event->changedAt->getTimestamp());
    }

    #[AsEventListener]
    public function partSent(OrderParcelSentEvent $event): void
    {
        $submission = $event->order->getSubmission();
        $this->webhooks->queue($submission->getForm(), $submission, WebhookEvent::FulfilmentChanged, (string) $event->sentAt->getTimestamp());
    }

    #[AsEventListener]
    public function withdrawn(OrderWithdrawnEvent $event): void
    {
        $submission = $event->order->getSubmission();
        $this->webhooks->queue($submission->getForm(), $submission, WebhookEvent::Withdrawn, $event->withdrawal->getUuid());
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Overdue;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Form\Domain\Webhook\WebhookEvent;
use Yiggle\Hive\Invoicing\Domain\Event\InvoiceOverdueEvent;
use Yiggle\Hive\Notification\Application\Webhook\EventListener\WebhookTrigger;

/**
 * @internal
 */
final readonly class InvoiceOverdueWebhook
{
    public function __construct(
        private WebhookTrigger $webhooks,
    ) {
    }

    #[AsEventListener]
    public function __invoke(InvoiceOverdueEvent $event): void
    {
        $submission = $event->invoice->getOrder()?->getSubmission();
        if ($submission !== null) {
            $this->webhooks->queue($submission->getForm(), $submission, WebhookEvent::InvoiceOverdue, $event->invoice->getId());
        }
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\OfflinePayment;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Form\Domain\Webhook\WebhookEvent;
use Yiggle\Hive\Notification\Application\Webhook\EventListener\WebhookTrigger;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaymentReceivedEvent;

/**
 * @internal
 */
final readonly class PaymentReceivedWebhook
{
    public function __construct(
        private WebhookTrigger $webhooks,
    ) {
    }

    #[AsEventListener]
    public function __invoke(OrderPaymentReceivedEvent $event): void
    {
        $submission = $event->order->getSubmission();
        $this->webhooks->queue($submission->getForm(), $submission, WebhookEvent::PaymentReceived, $event->paymentId);
    }
}

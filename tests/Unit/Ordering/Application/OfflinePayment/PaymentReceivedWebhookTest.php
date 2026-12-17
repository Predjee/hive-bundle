<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ordering\Application\OfflinePayment;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Webhook\Webhook;
use Yiggle\Hive\Form\Domain\Webhook\WebhookEvent;
use Yiggle\Hive\Notification\Application\Webhook\EventListener\WebhookTrigger;
use Yiggle\Hive\Notification\Application\Webhook\Message\SendWebhook;
use Yiggle\Hive\Ordering\Application\OfflinePayment\PaymentReceivedWebhook;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaymentReceivedEvent;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Shared\RecordingBus;

final class PaymentReceivedWebhookTest extends TestCase
{
    public function testEachPaymentCallsTheWebhooksListeningToItOnce(): void
    {
        $form = new Form('form');
        $form->connectWebhooks([
            new Webhook('payments', 'https://hooks.example/payments', [WebhookEvent::PaymentReceived], 'secret'),
            new Webhook('completed', 'https://hooks.example/completed', [WebhookEvent::Completed], 'secret'),
        ]);
        $order = InvoiceFixtures::order(new Submission($form, 'a'));
        $bus = new RecordingBus();

        new PaymentReceivedWebhook(new WebhookTrigger($bus))(new OrderPaymentReceivedEvent($order, 'payment-1', new Money(1000, 'EUR'), new \DateTimeImmutable('2027-03-10')));

        self::assertEquals([new SendWebhook('a', 'payments', 'submission.payment_received', 'payment-1')], $bus->dispatched);
    }
}

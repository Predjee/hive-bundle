<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Overdue;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Webhook\Webhook;
use Yiggle\Hive\Form\Domain\Webhook\WebhookEvent;
use Yiggle\Hive\Invoicing\Application\Overdue\InvoiceOverdueWebhook;
use Yiggle\Hive\Invoicing\Domain\Event\InvoiceOverdueEvent;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Notification\Application\Webhook\EventListener\WebhookTrigger;
use Yiggle\Hive\Notification\Application\Webhook\Message\SendWebhook;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Shared\RecordingBus;

final class InvoiceOverdueWebhookTest extends TestCase
{
    public function testAnOverdueInvoiceCallsTheWebhooksListeningToItOnce(): void
    {
        $form = new Form('form');
        $form->connectWebhooks([
            new Webhook('overdue', 'https://hooks.example/overdue', [WebhookEvent::InvoiceOverdue], 'secret'),
            new Webhook('completed', 'https://hooks.example/completed', [WebhookEvent::Completed], 'secret'),
        ]);
        $invoice = Invoice::forOrder(InvoiceFixtures::order(new Submission($form, 'a')), InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), '2027-00001', new \DateTimeImmutable('2027-03-01'));
        $bus = new RecordingBus();

        new InvoiceOverdueWebhook(new WebhookTrigger($bus))(new InvoiceOverdueEvent($invoice));

        self::assertEquals([new SendWebhook('a', 'overdue', 'submission.invoice_overdue', $invoice->getId())], $bus->dispatched);
    }
}

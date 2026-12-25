<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\Application\Fulfilment;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Webhook\Webhook;
use Yiggle\Hive\Form\Domain\Webhook\WebhookEvent;
use Yiggle\Hive\Notification\Application\Webhook\EventListener\WebhookTrigger;
use Yiggle\Hive\Notification\Application\Webhook\Message\SendWebhook;
use Yiggle\Hive\Shop\Application\Fulfilment\ShopWebhooks;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\Event\OrderFulfilmentChangedEvent;
use Yiggle\Hive\Shop\Domain\Event\OrderWithdrawnEvent;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Shared\RecordingBus;

final class ShopWebhooksTest extends TestCase
{
    public function testEachChangeAndEachWithdrawalCallsTheWebhooksOfTheOrdersForm(): void
    {
        $form = new Form('checkout');
        $form->connectWebhooks([
            new Webhook('carrier', 'https://hooks.example/carrier', [WebhookEvent::FulfilmentChanged], 'secret'),
            new Webhook('support', 'https://hooks.example/support', [WebhookEvent::Withdrawn], 'secret'),
        ]);
        $order = InvoiceFixtures::order(new Submission($form, 'a'));
        $bus = new RecordingBus();
        $webhooks = new ShopWebhooks(new WebhookTrigger($bus));

        $webhooks->moved(new OrderFulfilmentChangedEvent($order, DeliveryWay::Send, FulfilmentState::Sent, new \DateTimeImmutable('@1800000000')));
        $webhooks->withdrawn(new OrderWithdrawnEvent($order, new Submission(new Form('withdrawal'), 'w')));

        self::assertEquals([
            new SendWebhook('a', 'carrier', 'submission.fulfilment_changed', '1800000000'),
            new SendWebhook('a', 'support', 'submission.withdrawn', 'w'),
        ], $bus->dispatched);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Notification\Infrastructure\Sulu\Admin;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Form\Application\Condition\ConditionFieldTypes;
use Yiggle\Hive\Form\Application\FieldType\FieldTypeRegistry;
use Yiggle\Hive\Form\Application\Pricing\NoPaymentProfile;
use Yiggle\Hive\Form\Domain\Webhook\WebhookEvent;
use Yiggle\Hive\Notification\Application\Webhook\Port\OfferedWebhookEventsInterface;
use Yiggle\Hive\Notification\Infrastructure\Sulu\Admin\NotificationAdmin;
use Yiggle\Hive\Tests\Support\Payment\InMemoryFormPaymentSettings;
use Yiggle\Hive\Tests\Support\Payment\PaymentProfiles;

final class NotificationAdminTest extends TestCase
{
    public function testWithoutMoneyContextsNoWebhookListensToRefunds(): void
    {
        $admin = new NotificationAdmin(new NoPaymentProfile(), self::noFieldTypes());

        self::assertSame([
            'webhookEvents' => ['submission.cancelled'],
            'fieldTypes' => [],
        ], $admin->getConfig());
    }

    public function testWithMoneyContextsAWebhookCanListenToRefunds(): void
    {
        $admin = new NotificationAdmin(PaymentProfiles::of(new InMemoryFormPaymentSettings()), self::noFieldTypes());

        self::assertSame(['submission.cancelled', 'submission.refunded', 'submission.payment_received', 'submission.invoice_overdue'], $admin->getConfig()['webhookEvents']);
    }

    public function testAnotherContextOffersItsOwnEvents(): void
    {
        $offer = new class() implements OfferedWebhookEventsInterface {
            public function webhookEvents(): array
            {
                return [WebhookEvent::Withdrawn];
            }
        };

        self::assertSame(['submission.cancelled', 'submission.withdrawn'], new NotificationAdmin(new NoPaymentProfile(), self::noFieldTypes(), [$offer])->getConfig()['webhookEvents']);
    }

    private static function noFieldTypes(): ConditionFieldTypes
    {
        return new ConditionFieldTypes(new FieldTypeRegistry(new ServiceLocator([])));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ordering\Application\Refund;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Yiggle\Hive\Ordering\Application\Refund\MoneyOfOrders;
use Yiggle\Hive\Ordering\Application\Refund\OrderRefunds;
use Yiggle\Hive\Ordering\Application\Refund\RefundableLines;
use Yiggle\Hive\Ordering\Application\Refund\RefundNotPossible;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundFailedEvent;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Payment\Application\PaymentProviderRegistryInterface;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryRefunds;
use Yiggle\Hive\Tests\Support\Ordering\RefundFixtures;
use Yiggle\Hive\Tests\Support\Payment\InMemorySubmissionPayments;
use Yiggle\Hive\Tests\Support\Payment\RecordingRefundProvider;

final class MoneyOfOrdersTest extends TestCase
{
    public function testWhatThePaymentProviderRefusedIsAskedAgainAndNeverPaidTwice(): void
    {
        [$order, $payment] = RefundFixtures::paidOrder();
        $provider = new RecordingRefundProvider();
        $registry = $this->createStub(PaymentProviderRegistryInterface::class);
        $registry->method('get')->willReturn($provider);
        $refunds = new InMemoryRefunds();
        $failed = [];
        $events = new EventDispatcher();
        $events->addListener(OrderRefundFailedEvent::class, static function (OrderRefundFailedEvent $event) use (&$failed): void {
            $failed[] = $event->refund->getIdempotencyKey();
        });
        $money = new MoneyOfOrders(new OrderRefunds($refunds, InMemorySubmissionPayments::with($payment), $registry, $events, new MockClock('2027-03-02 09:00')), new RefundableLines($refunds), $refunds);
        $units = [
            $order->getLines()[0]->getPosition() => 1,
        ];

        $provider->answer = RefundStatus::Failed;
        try {
            $money->sendBack($order, $units, 'called-off');
            self::fail('It did not go back.');
        } catch (RefundNotPossible $refused) {
            self::assertSame(RefundNotPossible::PROVIDER_FAILED, $refused->reason);
        }
        self::assertNull($money->resume($order, 'called-off')?->amount, 'Nothing is on its way.');
        $provider->answer = RefundStatus::Refunded;
        self::assertTrue($money->sendBack($order, $units, 'called-off'));
        self::assertTrue($money->sendBack($order, $units, 'called-off'));

        self::assertSame(['called-off', 'called-off-2'], array_column($provider->refunds, 1));
        self::assertSame(['called-off'], $failed);
    }
}

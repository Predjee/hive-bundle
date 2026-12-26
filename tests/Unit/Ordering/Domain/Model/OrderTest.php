<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ordering\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderBuyer;
use Yiggle\Hive\Ordering\Domain\Model\OrderLine;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineAmounts;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineOrigin;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineText;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Submission\Domain\Model\Submission;

final class OrderTest extends TestCase
{
    public function testTotalIsTheSumOfTheLines(): void
    {
        $order = $this->order();

        self::assertSame(750, $order->getTotal()->minor);
        self::assertSame('EUR', $order->getTotal()->currency);
        self::assertSame(OrderState::Placed, $order->getState());
    }

    public function testCompletedPaymentPaysTheOrderOnce(): void
    {
        $order = $this->order();
        $at = new \DateTimeImmutable('2026-12-04 12:00');

        $payment = $this->paymentAttempt($order, PaymentStatus::Completed);

        self::assertTrue($order->followPayment($payment, true, $at));
        self::assertFalse($order->followPayment($payment, true, new \DateTimeImmutable()));
        self::assertSame(OrderState::Paid, $order->getState());
        self::assertSame($at, $order->getPaidAt());
        self::assertTrue($order->keeps($payment));
    }

    public function testASecondCompletedAttemptIsExtraMoneyTheOrderDoesNotKeep(): void
    {
        $order = $this->order();
        $first = $this->paymentAttempt($order, PaymentStatus::Completed);
        $second = $this->paymentAttempt($order, PaymentStatus::Completed);
        $at = new \DateTimeImmutable('2026-12-04 12:00');
        $order->followPayment($first, false, $at);

        self::assertFalse($order->followPayment($second, true, new \DateTimeImmutable()));
        self::assertTrue($order->keeps($first));
        self::assertFalse($order->keeps($second));
        self::assertSame($at, $order->getPaidAt());
    }

    public function testAnAttemptPaidAfterTheRegistrationWasCancelledDoesNotPayTheOrder(): void
    {
        $order = $this->order();
        $order->getSubmission()->cancel();
        $payment = $this->paymentAttempt($order, PaymentStatus::Completed);

        self::assertFalse($order->followPayment($payment, true, new \DateTimeImmutable()));
        self::assertSame(OrderState::Placed, $order->getState());
        self::assertFalse($order->keeps($payment));
    }

    public function testAChargebackOfAnExtraPaymentLeavesTheOrderPaid(): void
    {
        $order = $this->order();
        $kept = $this->paymentAttempt($order, PaymentStatus::Completed);
        $order->followPayment($kept, false, new \DateTimeImmutable());
        $extra = $this->paymentAttempt($order, PaymentStatus::Completed);
        $extra->transitionTo(PaymentStatus::ChargedBack);

        self::assertFalse($order->followPayment($extra, true, new \DateTimeImmutable()));
        self::assertSame(OrderState::Paid, $order->getState());
    }

    public function testFailedLatestAttemptCancelsAndARetryStillPays(): void
    {
        $order = $this->order();

        self::assertFalse($order->followPayment($this->paymentAttempt($order, PaymentStatus::Failed), false, new \DateTimeImmutable()));
        self::assertSame(OrderState::Placed, $order->getState());
        self::assertTrue($order->followPayment($this->paymentAttempt($order, PaymentStatus::Expired), true, new \DateTimeImmutable()));
        self::assertSame(OrderState::Cancelled, $order->getState());
        self::assertTrue($order->followPayment($this->paymentAttempt($order, PaymentStatus::Completed), true, new \DateTimeImmutable()));
        self::assertSame(OrderState::Paid, $order->getState());
        self::assertFalse($order->followPayment($this->paymentAttempt($order, PaymentStatus::Cancelled), true, new \DateTimeImmutable()));
        self::assertSame(OrderState::Paid, $order->getState());
    }

    public function testStoredLinesNeverChange(): void
    {
        $order = $this->order();

        $this->expectException(\LogicException::class);
        $order->getLines()[0]->shareDiscount(10);
    }

    private function order(): Order
    {
        return new Order(new Submission(new \Yiggle\Hive\Form\Domain\Model\Form()), 'eur', [
            new OrderLine(0, OrderLineKind::Item, new OrderLineText('Ticket'), new OrderLineAmounts(2, 500, true, 1000, 0, 1000)),
            new OrderLine(1, OrderLineKind::Discount, new OrderLineText('Discount'), new OrderLineAmounts(1, -250, true, -250, 0, -250), origin: new OrderLineOrigin(sourceOption: 'CODE')),
        ], new \DateTimeImmutable());
    }

    public function testAChargebackEndsAPaidOrEvenARefundedOrder(): void
    {
        $order = $this->order();
        $at = new \DateTimeImmutable('2026-12-14 09:00');

        $payment = $this->paymentAttempt($order, PaymentStatus::Completed);
        $order->followPayment($payment, true, $at);
        $order->followRefunds(750, $at);
        $payment->transitionTo(PaymentStatus::ChargedBack);
        self::assertTrue($order->followPayment($payment, true, $at));
        self::assertSame(OrderState::ChargedBack, $order->getState());
        self::assertSame($at, $order->getChargedBackAt());
        self::assertFalse($order->getState()->hasRefundableMoney());
    }

    public function testOnlyItsPaymentProviderPaysAnOrderPaidOnline(): void
    {
        $order = $this->order();

        $this->expectException(\DomainException::class);
        $order->offlinePayments()->receive(750, new \DateTimeImmutable(), new \DateTimeImmutable());
    }

    public function testMoneyReceivedTodayPaysThePlacedOrderOnceAtTheCurrentTime(): void
    {
        $order = $this->placedOn('2026-12-10 15:00');
        $now = new \DateTimeImmutable('2026-12-14 11:30');

        self::assertNotNull($order->offlinePayments()->receive(1000, new \DateTimeImmutable('2026-12-14'), $now));
        self::assertNull($order->offlinePayments()->receive(1000, new \DateTimeImmutable('2026-12-14'), $now));
        self::assertSame(OrderState::Paid, $order->getState());
        self::assertEquals($now, $order->getPaidAt());
        self::assertSame(0, $order->getOpenAmount()->minor);
    }

    public function testMoneyReceivedEarlierIsNeverPaidBeforeTheOrder(): void
    {
        $order = $this->placedOn('2026-12-10 15:00');

        $order->offlinePayments()->receive(1000, new \DateTimeImmutable('2026-12-10'), new \DateTimeImmutable('2026-12-14 11:30'));

        self::assertEquals(new \DateTimeImmutable('2026-12-10 15:00'), $order->getPaidAt());
    }

    public function testTheDayMoneyCameInIsADayOfTheSeller(): void
    {
        $order = $this->placedOn('2026-12-11 02:00 UTC');
        $newYork = new \DateTimeZone('America/New_York');
        $now = new \DateTimeImmutable('2026-12-14 02:00 UTC');

        self::assertTrue($order->offlinePayments()->canReceiveOn(new \DateTimeImmutable('2026-12-10', $newYork), $now), 'It was still the 10th in New York.');
        self::assertFalse($order->offlinePayments()->canReceiveOn(new \DateTimeImmutable('2026-12-14', $newYork), $now), 'And it is still the 13th.');

        $order->offlinePayments()->receive(1000, new \DateTimeImmutable('2026-12-12', $newYork), $now);
        self::assertSame('2026-12-12T00:00:00-05:00', $order->getPaidAt()?->setTimezone($newYork)->format(\DATE_ATOM));
    }

    public function testMoneyIsReceivedFromTheDayOfTheOrderUpToToday(): void
    {
        $order = $this->placedOn('2026-12-10 15:00');
        $now = new \DateTimeImmutable('2026-12-14 11:30');

        self::assertTrue($order->offlinePayments()->canReceiveOn(new \DateTimeImmutable('2026-12-10'), $now));
        self::assertTrue($order->offlinePayments()->canReceiveOn(new \DateTimeImmutable('2026-12-14 23:00'), $now));
        self::assertFalse($order->offlinePayments()->canReceiveOn(new \DateTimeImmutable('2026-12-09'), $now));
        self::assertFalse($order->offlinePayments()->canReceiveOn(new \DateTimeImmutable('2026-12-15'), $now));

        $this->expectException(\DomainException::class);
        $order->offlinePayments()->receive(1000, new \DateTimeImmutable('2026-12-15'), $now);
    }

    public function testPartPaymentsPayTheOrderOnTheDayTheyReachTheTotal(): void
    {
        $order = $this->placedOn('2026-12-10 15:00');
        $now = new \DateTimeImmutable('2026-12-14 11:30');

        $order->offlinePayments()->receive(400, new \DateTimeImmutable('2026-12-11'), $now);
        self::assertSame(OrderState::Placed, $order->getState());
        self::assertSame(600, $order->getOpenAmount()->minor);

        $order->offlinePayments()->receive(600, new \DateTimeImmutable('2026-12-12'), $now);
        self::assertSame(OrderState::Paid, $order->getState());
        self::assertEquals(new \DateTimeImmutable('2026-12-12'), $order->getPaidAt());
    }

    public function testAShortPaymentIsSettledAsADifferenceWithAReason(): void
    {
        $order = $this->placedOn('2026-12-10 15:00');
        $now = new \DateTimeImmutable('2026-12-14 11:30');
        $order->offlinePayments()->receive(985, new \DateTimeImmutable('2026-12-14'), $now);

        $difference = $order->offlinePayments()->settle('Bank charges', new \DateTimeImmutable('2026-12-14'), $now);

        self::assertSame(15, $difference->getAmountMinor());
        self::assertSame('Bank charges', $difference->getReason());
        self::assertSame(OrderState::Paid, $order->getState());
        self::assertSame(0, $order->getOpenAmount()->minor);
    }

    public function testNothingReceivedCannotBeSettledAsADifference(): void
    {
        $order = $this->placedOn('2026-12-10 15:00');

        $this->expectException(\DomainException::class);
        $order->offlinePayments()->settle('Never paid', new \DateTimeImmutable('2026-12-14'), new \DateTimeImmutable('2026-12-14 11:30'));
    }

    public function testAnOverpaymentIsOpenAsMoneyToPayBack(): void
    {
        $order = $this->placedOn('2026-12-10 15:00');
        $now = new \DateTimeImmutable('2026-12-14 11:30');
        $order->offlinePayments()->receive(1200, new \DateTimeImmutable('2026-12-14'), $now);
        self::assertSame(-200, $order->getOpenAmount()->minor);

        $order->offlinePayments()->payBack(200, new \DateTimeImmutable('2026-12-14'), $now);

        self::assertSame(0, $order->getOpenAmount()->minor);
        self::assertSame(OrderState::Paid, $order->getState());
    }

    public function testNoMoreIsPaidBackThanWasPaidTooMuch(): void
    {
        $order = $this->placedOn('2026-12-10 15:00');
        $now = new \DateTimeImmutable('2026-12-14 11:30');
        $order->offlinePayments()->receive(1200, new \DateTimeImmutable('2026-12-14'), $now);

        $this->expectException(\DomainException::class);
        $order->offlinePayments()->payBack(201, new \DateTimeImmutable('2026-12-14'), $now);
    }

    public function testTheLatestReceivedPaymentIsTakenBackFirstAndReopensThePaidOrder(): void
    {
        $order = $this->placedOn('2026-12-10 15:00');
        $first = $order->offlinePayments()->receive(400, new \DateTimeImmutable('2026-12-11'), new \DateTimeImmutable('2026-12-14 11:00'));
        $second = $order->offlinePayments()->receive(600, new \DateTimeImmutable('2026-12-14'), new \DateTimeImmutable('2026-12-14 11:30'));

        self::assertSame($second, $order->offlinePayments()->undoLatest());
        self::assertSame(OrderState::Placed, $order->getState());
        self::assertNull($order->getPaidAt());
        self::assertSame($first, $order->offlinePayments()->undoLatest());
        self::assertNull($order->offlinePayments()->undoLatest());
        self::assertSame(1000, $order->getOpenAmount()->minor);
    }

    public function testARefundedOrderKeepsItsReceivedPayments(): void
    {
        $order = $this->placedOn('2026-12-10 15:00');
        $at = new \DateTimeImmutable('2026-12-14 09:00');
        $order->offlinePayments()->receive(1000, new \DateTimeImmutable('2026-12-14'), $at);
        $order->followRefunds(250, $at);

        $this->expectException(\DomainException::class);
        $order->offlinePayments()->undoLatest();
    }

    public function testOnlyAnUnpaidOrderWithoutMoneyReceivedIsCancelled(): void
    {
        $at = new \DateTimeImmutable('2026-12-14 11:30');
        $unpaid = $this->placedOn('2026-12-10 15:00');
        $partlyPaid = $this->placedOn('2026-12-10 15:00');
        $partlyPaid->offlinePayments()->receive(400, new \DateTimeImmutable('2026-12-12'), $at);

        self::assertTrue($unpaid->cancelUnpaid($at));
        self::assertFalse($unpaid->cancelUnpaid($at));
        self::assertSame(OrderState::Cancelled, $unpaid->getState());
        self::assertSame(0, $unpaid->getOpenAmount()->minor);
        self::assertFalse($partlyPaid->cancelUnpaid($at));
        self::assertSame(OrderState::Placed, $partlyPaid->getState());
    }

    public function testAnOrderPaidOnlineHasNothingOpen(): void
    {
        $order = $this->placedOn('2026-12-10 15:00');
        $order->followPayment($this->paymentAttempt($order, PaymentStatus::Completed), true, new \DateTimeImmutable('2026-12-14 09:00'));

        self::assertSame(0, $order->getOpenAmount()->minor);
    }

    private function paymentAttempt(Order $order, PaymentStatus $status): SubmissionPayment
    {
        $payment = new SubmissionPayment(Submission::of($order->getSubmission()), 750, 'EUR', 'test');
        $payment->transitionTo($status);

        return $payment;
    }

    private function placedOn(string $at): Order
    {
        return new Order(new Submission(new \Yiggle\Hive\Form\Domain\Model\Form()), 'eur', [
            new OrderLine(0, OrderLineKind::Item, new OrderLineText('Ticket'), new OrderLineAmounts(2, 500, true, 1000, 0, 1000)),
        ], new \DateTimeImmutable($at), new OrderBuyer(paymentMethod: OrderPaymentMethod::Offline));
    }
}

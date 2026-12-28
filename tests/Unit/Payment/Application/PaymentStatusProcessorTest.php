<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Payment\Application;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Form\Domain\Mail\StatusMail;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Notification\Application\Mail\Message\SendStatusMail;
use Yiggle\Hive\Ordering\Domain\Event\ExtraPaymentReceivedEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaidEvent;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderLine;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineAmounts;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineText;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Payment\Application\Mail\PaymentMailTypes;
use Yiggle\Hive\Payment\Application\PaymentProviderRegistryInterface;
use Yiggle\Hive\Payment\Application\PaymentStatusProcessor;
use Yiggle\Hive\Payment\Domain\Event\PaymentChargedBackEvent;
use Yiggle\Hive\Payment\Domain\Mail\StatusMailType;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPaymentInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Application\Availability\SubmissionReservations;
use Yiggle\Hive\Submission\Application\Capacity\CapacityService;
use Yiggle\Hive\Submission\Application\Message\ProcessSubmission;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCompletedEvent;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;
use Yiggle\Hive\Tests\Support\Kernel\Payment\TestPaymentProvider;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryOrders;
use Yiggle\Hive\Tests\Support\Payment\InMemorySubmissionPayments;
use Yiggle\Hive\Tests\Support\Payment\PaymentStatusProcessors;
use Yiggle\Hive\Tests\Support\Submission\InMemoryCapacityCounter;
use Yiggle\Hive\Tests\Support\Submission\InMemoryReservations;
use Yiggle\Hive\Tests\Support\Submission\RecordingAvailability;
use Yiggle\Hive\Tests\Unit\Payment\Domain\Model\PaymentStatusTest;

final class PaymentStatusProcessorTest extends TestCase
{
    private InMemorySubmissionPayments $payments;

    #[\Override]
    protected function setUp(): void
    {
        $this->payments = new InMemorySubmissionPayments();
    }

    #[DataProviderExternal(PaymentStatusTest::class, 'transitions')]
    public function testStatusTransitions(PaymentStatus $from, PaymentStatus $to, bool $allowed): void
    {
        $payment = $this->payment($from);
        $submission = $payment->getSubmission();
        $repo = $this->createMock(SubmissionRepositoryInterface::class);
        $repo->expects($allowed && $from !== $to ? self::once() : self::never())->method('save')->with($submission);
        $provider = new TestPaymentProvider();
        $provider->status = $to;
        $registry = $this->createStub(PaymentProviderRegistryInterface::class);
        $registry->method('get')->willReturn($provider);
        $events = $this->createMock(EventDispatcherInterface::class);
        $bus = $this->createMock(MessageBusInterface::class);
        $completed = $allowed && $from !== PaymentStatus::Completed && $to === PaymentStatus::Completed;
        $chargedBack = $allowed && $from !== $to && $to === PaymentStatus::ChargedBack;
        $events->expects($completed || $chargedBack ? self::once() : self::never())->method('dispatch')
            ->with(self::isInstanceOf($chargedBack ? PaymentChargedBackEvent::class : SubmissionCompletedEvent::class));
        $bus->expects($completed ? self::once() : self::never())->method('dispatch')
            ->with(self::isInstanceOf(ProcessSubmission::class))
            ->willReturnCallback(static fn (object $message): Envelope => Envelope::wrap($message));

        $processor = PaymentStatusProcessors::build($repo, $registry, $events, $bus, $this->payments, new PaymentMailTypes($this->payments));
        $expected = $allowed ? $to : $from;
        self::assertSame($expected, $processor->processByTransactionId('test', 'tr_123'));
        self::assertSame($expected, $payment->getStatus());
        self::assertSame($expected === PaymentStatus::Completed || \in_array($from, [PaymentStatus::Completed, PaymentStatus::Refunded, PaymentStatus::ChargedBack], true) ? SubmissionStatus::Completed : SubmissionStatus::AwaitingPayment, $submission->getStatus());
    }

    public function testAReferenceOfAnotherProviderIsUnknown(): void
    {
        $this->payment(PaymentStatus::Completed);
        $repo = $this->createMock(SubmissionRepositoryInterface::class);
        $repo->expects(self::never())->method('save');
        $registry = $this->createMock(PaymentProviderRegistryInterface::class);
        $registry->expects(self::never())->method('get');
        $processor = PaymentStatusProcessors::build($repo, $registry, $this->createStub(EventDispatcherInterface::class), $this->createStub(MessageBusInterface::class), $this->payments, new PaymentMailTypes($this->payments));

        self::assertNull($processor->processByTransactionId('other', 'tr_123'));
    }

    public function testProviderFailurePreservesStatusAndPropagatesException(): void
    {
        $payment = $this->payment(PaymentStatus::Completed);
        $repo = $this->createMock(SubmissionRepositoryInterface::class);
        $repo->expects(self::never())->method('save');
        $provider = new TestPaymentProvider();
        $provider->failFetch = true;
        $registry = $this->createStub(PaymentProviderRegistryInterface::class);
        $registry->method('get')->willReturn($provider);
        $processor = PaymentStatusProcessors::build($repo, $registry, $this->createStub(EventDispatcherInterface::class), $this->createStub(MessageBusInterface::class), $this->payments, new PaymentMailTypes($this->payments));

        try {
            $processor->processByTransactionId('test', 'tr_123');
            self::fail('Expected a provider exception.');
        } catch (\RuntimeException $exception) {
            self::assertSame('Test provider outage.', $exception->getMessage());
            self::assertSame(PaymentStatus::Completed, $payment->getStatus());
        }
    }

    public function testDuplicateCompletedNotificationsDoNotQueueProcessingAgain(): void
    {
        $this->payment(PaymentStatus::Pending);
        $repo = $this->createMock(SubmissionRepositoryInterface::class);
        $repo->expects(self::once())->method('save');
        $provider = new TestPaymentProvider();
        $provider->status = PaymentStatus::Completed;
        $registry = $this->createStub(PaymentProviderRegistryInterface::class);
        $registry->method('get')->willReturn($provider);
        $events = $this->createMock(EventDispatcherInterface::class);
        $events->expects(self::once())->method('dispatch');
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::once())->method('dispatch')->willReturn(new Envelope(new ProcessSubmission('sub-123')));
        $processor = PaymentStatusProcessors::build($repo, $registry, $events, $bus, $this->payments, new PaymentMailTypes($this->payments));

        $processor->processByTransactionId('test', 'tr_123');
        $processor->processByTransactionId('test', 'tr_123');
    }

    public function testConcurrentRequestThatLosesTheClaimLeavesFollowUpsToTheWinner(): void
    {
        $payment = $this->payment(PaymentStatus::Pending);
        $this->payments->meanwhile = static fn (): bool => $payment->transitionTo(PaymentStatus::Completed);
        $repo = $this->createMock(SubmissionRepositoryInterface::class);
        $repo->expects(self::never())->method('save');
        $provider = new TestPaymentProvider();
        $provider->status = PaymentStatus::Completed;
        $registry = $this->createStub(PaymentProviderRegistryInterface::class);
        $registry->method('get')->willReturn($provider);
        $events = $this->createMock(EventDispatcherInterface::class);
        $events->expects(self::never())->method('dispatch');
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::never())->method('dispatch');
        $processor = PaymentStatusProcessors::build($repo, $registry, $events, $bus, $this->payments, new PaymentMailTypes($this->payments));

        self::assertSame(PaymentStatus::Completed, $processor->processByTransactionId('test', 'tr_123'));
    }

    public function testAnotherAmountOrCurrencyThanWasAskedCompletesNothing(): void
    {
        foreach ([new Money(999, 'EUR'), new Money(1000, 'USD')] as $paid) {
            $this->payments = new InMemorySubmissionPayments();
            $payment = $this->payment(PaymentStatus::Open);
            $order = $this->orderOf($payment);
            [$processor, $announced] = $this->processorAnnouncing($order, $paid);

            self::assertSame(PaymentStatus::Open, $processor->processByTransactionId('test', 'tr_123'));
            self::assertSame(SubmissionStatus::AwaitingPayment, $payment->getSubmission()->getStatus());
            self::assertSame([], $announced->getArrayCopy());
        }
    }

    public function testTheAmountAskedOrMoreCompletesTheOrder(): void
    {
        foreach ([new Money(1000, 'EUR'), new Money(1100, 'EUR')] as $paid) {
            $this->payments = new InMemorySubmissionPayments();
            [$processor, $announced] = $this->processorAnnouncing($this->orderOf($this->payment(PaymentStatus::Open)), $paid);

            self::assertSame(PaymentStatus::Completed, $processor->processByTransactionId('test', 'tr_123'));
            self::assertCount(1, $announced);
        }
    }

    #[DataProvider('failedTransitions')]
    public function testFailedPaymentQueuesTheFailedMailOnce(PaymentStatus $from, PaymentStatus $to, bool $enabled, bool $expectMail): void
    {
        $payment = $this->payment($from);
        $submission = $payment->getSubmission();
        $submission->getForm()->changeMailSettings($submission->getForm()->getMailSettings()->withStatusMail(StatusMailType::PaymentFailed, new StatusMail($enabled)));
        $repo = $this->createStub(SubmissionRepositoryInterface::class);
        $provider = new TestPaymentProvider();
        $provider->status = $to;
        $registry = $this->createStub(PaymentProviderRegistryInterface::class);
        $registry->method('get')->willReturn($provider);
        $sent = [];
        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')->willReturnCallback(static function (object $message) use (&$sent): Envelope {
            $sent[] = $message;

            return Envelope::wrap($message);
        });

        PaymentStatusProcessors::build($repo, $registry, $this->createStub(EventDispatcherInterface::class), $bus, $this->payments, new PaymentMailTypes($this->payments))->processByTransactionId('test', 'tr_123');

        $mails = array_values(array_filter($sent, static fn (object $message): bool => $message instanceof SendStatusMail));
        self::assertCount($expectMail ? 1 : 0, $mails);
        if ($expectMail) {
            self::assertSame('payment_failed', $mails[0]->type);
            self::assertSame('sub-123', $mails[0]->submissionUuid);
        }
    }

    /**
     * @return iterable<string, array{PaymentStatus, PaymentStatus, bool, bool}>
     */
    public static function failedTransitions(): iterable
    {
        yield 'cancelled' => [PaymentStatus::Open, PaymentStatus::Cancelled, true, true];
        yield 'expired' => [PaymentStatus::Pending, PaymentStatus::Expired, true, true];
        yield 'switched off' => [PaymentStatus::Open, PaymentStatus::Failed, false, false];
        yield 'already failed' => [PaymentStatus::Failed, PaymentStatus::Cancelled, true, false];
        yield 'paid' => [PaymentStatus::Open, PaymentStatus::Completed, true, false];
    }

    public function testCompletedPaymentPaysTheOrderAndAnnouncesItOnce(): void
    {
        $payment = $this->payment(PaymentStatus::Open);
        $orders = new InMemoryOrders();
        $order = new Order(Submission::of($payment->getSubmission()), 'EUR', [new OrderLine(0, OrderLineKind::Item, new OrderLineText('Ticket'), new OrderLineAmounts(1, 1000, true, 1000, 0, 1000))], new \DateTimeImmutable());
        $orders->add($order);
        $provider = new TestPaymentProvider();
        $provider->status = PaymentStatus::Completed;
        $registry = $this->createStub(PaymentProviderRegistryInterface::class);
        $registry->method('get')->willReturn($provider);
        $events = new EventDispatcher();
        $paid = [];
        $events->addListener(OrderPaidEvent::class, static function (OrderPaidEvent $event) use (&$paid): void {
            $paid[] = $event->order;
        });
        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')->willReturnCallback(static fn (object $message): Envelope => Envelope::wrap($message));
        $processor = PaymentStatusProcessors::build($this->createStub(SubmissionRepositoryInterface::class), $registry, $events, $bus, $this->payments, new PaymentMailTypes($this->payments), orders: $orders);

        $processor->processByTransactionId('test', 'tr_123');
        $processor->processByTransactionId('test', 'tr_123');

        self::assertSame(OrderState::Paid, $order->getState());
        self::assertSame([$order], $paid);
    }

    public function testASecondPaidAttemptIsAnnouncedAsExtraMoneyAndLeavesTheOrderAlone(): void
    {
        $first = $this->payment(PaymentStatus::Open);
        $order = $this->orderOf($first);
        $second = new SubmissionPayment(Submission::of($first->getSubmission()), 1000, 'EUR', 'test');
        $second->recordCheckout('tr_456');
        $this->payments->add($second);
        [$processor, $paid, $extra] = $this->processorAnnouncing($order);

        $processor->processByTransactionId('test', 'tr_123');
        $processor->processByTransactionId('test', 'tr_456');

        self::assertSame(OrderState::Paid, $order->getState());
        self::assertTrue($order->keeps($first));
        self::assertSame([$order], $paid->getArrayCopy());
        self::assertSame([$second], $extra->getArrayCopy());
    }

    public function testAnAttemptPaidAfterCancellingIsAnnouncedAsExtraMoneyAndPaysNothing(): void
    {
        $payment = $this->payment(PaymentStatus::Open);
        $order = $this->orderOf($payment);
        $payment->getSubmission()->cancel();
        [$processor, $paid, $extra] = $this->processorAnnouncing($order);

        $processor->processByTransactionId('test', 'tr_123');

        self::assertSame(SubmissionStatus::Cancelled, $payment->getSubmission()->getStatus());
        self::assertSame(OrderState::Placed, $order->getState());
        self::assertSame([], $paid->getArrayCopy());
        self::assertSame([$payment], $extra->getArrayCopy());
    }

    public function testFailedLatestAttemptCancelsTheOrder(): void
    {
        $payment = $this->payment(PaymentStatus::Open);
        $orders = new InMemoryOrders();
        $order = new Order(Submission::of($payment->getSubmission()), 'EUR', [new OrderLine(0, OrderLineKind::Item, new OrderLineText('Ticket'), new OrderLineAmounts(1, 1000, true, 1000, 0, 1000))], new \DateTimeImmutable());
        $orders->add($order);
        $provider = new TestPaymentProvider();
        $provider->status = PaymentStatus::Failed;
        $registry = $this->createStub(PaymentProviderRegistryInterface::class);
        $registry->method('get')->willReturn($provider);
        $processor = PaymentStatusProcessors::build($this->createStub(SubmissionRepositoryInterface::class), $registry, new EventDispatcher(), $this->createStub(MessageBusInterface::class), $this->payments, new PaymentMailTypes($this->payments), orders: $orders);

        $processor->processByTransactionId('test', 'tr_123');

        self::assertSame(OrderState::Cancelled, $order->getState());
    }

    #[DataProvider('reservationOutcomes')]
    public function testTheLatestAttemptConfirmsOrReleasesThePlaces(PaymentStatus $to, ?string $expected): void
    {
        $this->payment(PaymentStatus::Open);
        $provider = new TestPaymentProvider();
        $provider->status = $to;
        $registry = $this->createStub(PaymentProviderRegistryInterface::class);
        $registry->method('get')->willReturn($provider);
        $availability = new RecordingAvailability();
        $reservations = new SubmissionReservations(new CapacityService(new InMemoryCapacityCounter()), new InMemoryReservations(), [$availability]);
        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')->willReturnCallback(static fn (object $message): Envelope => new Envelope($message));
        $processor = PaymentStatusProcessors::build($this->createStub(SubmissionRepositoryInterface::class), $registry, new EventDispatcher(), $bus, $this->payments, new PaymentMailTypes($this->payments), reservations: $reservations);

        $processor->processByTransactionId('test', 'tr_123');

        self::assertSame($expected === null ? [] : [$expected . ' sub-123'], $availability->calls);
    }

    /**
     * @return iterable<string, array{PaymentStatus, string|null}>
     */
    public static function reservationOutcomes(): iterable
    {
        yield 'paid' => [PaymentStatus::Completed, 'confirm'];
        yield 'failed' => [PaymentStatus::Failed, 'release'];
        yield 'expired' => [PaymentStatus::Expired, 'release'];
        yield 'cancelled' => [PaymentStatus::Cancelled, 'release'];
        yield 'still open' => [PaymentStatus::Pending, null];
    }

    private function orderOf(SubmissionPayment $payment): Order
    {
        return new Order(Submission::of($payment->getSubmission()), 'EUR', [new OrderLine(0, OrderLineKind::Item, new OrderLineText('Ticket'), new OrderLineAmounts(1, 1000, true, 1000, 0, 1000))], new \DateTimeImmutable());
    }

    /**
     * @return array{PaymentStatusProcessor, \ArrayObject<int, Order>, \ArrayObject<int, SubmissionPaymentInterface>}
     */
    private function processorAnnouncing(Order $order, ?Money $paidAtProvider = null): array
    {
        $orders = new InMemoryOrders();
        $orders->add($order);
        $provider = new TestPaymentProvider();
        $provider->status = PaymentStatus::Completed;
        $provider->paid = $paidAtProvider;
        $registry = $this->createStub(PaymentProviderRegistryInterface::class);
        $registry->method('get')->willReturn($provider);
        /** @var \ArrayObject<int, Order> $paid */
        $paid = new \ArrayObject();
        /** @var \ArrayObject<int, SubmissionPaymentInterface> $extra */
        $extra = new \ArrayObject();
        $events = new EventDispatcher();
        $events->addListener(OrderPaidEvent::class, static fn (OrderPaidEvent $event) => $paid->append(Order::of($event->order)));
        $events->addListener(ExtraPaymentReceivedEvent::class, static fn (ExtraPaymentReceivedEvent $event) => $extra->append($event->payment));
        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')->willReturnCallback(static fn (object $message): Envelope => Envelope::wrap($message));

        return [PaymentStatusProcessors::build($this->createStub(SubmissionRepositoryInterface::class), $registry, $events, $bus, $this->payments, new PaymentMailTypes($this->payments), orders: $orders), $paid, $extra];
    }

    private function payment(PaymentStatus $status): SubmissionPayment
    {
        $submission = new Submission(new Form('wizard-123'), 'sub-123');
        $payment = new SubmissionPayment($submission, 1000, 'EUR', 'test');
        $payment->recordCheckout('tr_123');
        $this->payments->add($payment);
        $paid = \in_array($status, [PaymentStatus::Completed, PaymentStatus::Refunded, PaymentStatus::ChargedBack], true);
        if ($paid) {
            $payment->transitionTo(PaymentStatus::Completed);
        }
        $status === PaymentStatus::ChargedBack ? $payment->recordChargeback(1000, new \DateTimeImmutable()) : $payment->transitionTo($status);
        $paid ? $submission->complete() : $submission->awaitPayment();

        return $payment;
    }
}

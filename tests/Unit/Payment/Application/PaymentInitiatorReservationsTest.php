<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Payment\Application;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Form\Domain\Model\AvailabilitySettings;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Payment\Application\PaymentHold;
use Yiggle\Hive\Payment\Application\PaymentInitiator;
use Yiggle\Hive\Payment\Application\PaymentProviderRegistryInterface;
use Yiggle\Hive\Payment\Application\PaymentReminders;
use Yiggle\Hive\Payment\Application\PaymentStart;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPaymentInterface;
use Yiggle\Hive\Submission\Application\Availability\SubmissionReservations;
use Yiggle\Hive\Submission\Application\Capacity\CapacityService;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;
use Yiggle\Hive\Submission\Domain\Model\SearchText;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;
use Yiggle\Hive\Tests\Support\Kernel\Payment\TestPaymentProvider;
use Yiggle\Hive\Tests\Support\Payment\InMemoryFormPaymentSettings;
use Yiggle\Hive\Tests\Support\Payment\InMemorySubmissionPayments;
use Yiggle\Hive\Tests\Support\Submission\InMemoryCapacityCounter;
use Yiggle\Hive\Tests\Support\Submission\InMemoryReservations;
use Yiggle\Hive\Tests\Support\Submission\RecordingAvailability;

final class PaymentInitiatorReservationsTest extends TestCase
{
    private InMemorySubmissionPayments $payments;

    private MockClock $clock;

    #[\Override]
    protected function setUp(): void
    {
        $this->payments = new InMemorySubmissionPayments();
        $this->clock = new MockClock('2027-03-02 09:00');
    }

    public function testAStartedPaymentHoldsThePlacesAgain(): void
    {
        $availability = new RecordingAvailability();
        [$form, $submission] = $this->placed();

        $this->initiator(new TestPaymentProvider(), $availability, $form)->startPayment($form, $submission);

        self::assertCount(1, $availability->calls);
        self::assertStringStartsWith('reserve form:form 1 sub', $availability->calls[0]);
    }

    public function testAPaymentThatCannotStartReleasesThePlaces(): void
    {
        $availability = new RecordingAvailability();
        $provider = new TestPaymentProvider();
        $provider->failStart = true;
        [$form, $submission] = $this->placed();

        try {
            $this->initiator($provider, $availability, $form)->startPayment($form, $submission);
            self::fail('The payment should not start.');
        } catch (\RuntimeException) {
        }

        self::assertSame('release sub', end($availability->calls));
    }

    public function testADoubleClickGoesOnWithTheSameCheckout(): void
    {
        $provider = new TestPaymentProvider();
        [$form, $submission] = $this->placed();
        $initiator = $this->initiator($provider, new RecordingAvailability(), $form);

        $first = $initiator->startPayment($form, $submission);
        $this->clock->sleep(2);
        self::assertSame($first, $initiator->startPayment($form, $submission));

        self::assertCount(1, $provider->startedSubmissions);
        self::assertCount(1, $this->payments->paymentsOf($submission));
    }

    public function testACustomerWhoComesBackLaterOrOwesSomethingElseGetsANewAttempt(): void
    {
        $provider = new TestPaymentProvider();
        [$form, $submission] = $this->placed();
        $initiator = $this->initiator($provider, new RecordingAvailability(), $form);

        $initiator->startPayment($form, $submission);
        $submission->price(1200, 'EUR');
        $initiator->startPayment($form, $submission);
        $this->clock->sleep(600);
        $initiator->startPayment($form, $submission);

        self::assertSame([1000, 1200, 1200], array_map(static fn (SubmissionPaymentInterface $payment): int => $payment->getAmountMinor(), $this->payments->paymentsOf($submission)));
    }

    public function testAnAttemptThatAnotherRequestNeverFinishedIsTakenOver(): void
    {
        $provider = new TestPaymentProvider();
        [$form, $submission] = $this->placed();
        $this->payments->add(new SubmissionPayment($submission, 1000, 'EUR', 'test')->markStarted($this->clock->now()));

        self::assertSame('https://payments.example/checkout', $this->initiator($provider, new RecordingAvailability(), $form)->startPayment($form, $submission));

        self::assertCount(1, $this->payments->paymentsOf($submission));
        self::assertGreaterThan('2027-03-02 09:00:05', $this->clock->now()->format('Y-m-d H:i:s'), 'It waits for the other request first.');
    }

    public function testASubmissionPaidMeanwhileKeepsWhatItHolds(): void
    {
        $availability = new RecordingAvailability();
        [$form, $submission] = $this->placed();
        $this->payments->meanwhile = static fn () => $submission->complete();

        try {
            $this->initiator(new TestPaymentProvider(), $availability, $form)->startPayment($form, $submission);
            self::fail('The payment should not start.');
        } catch (\RuntimeException) {
        }

        self::assertSame([], $availability->calls);
    }

    /**
     * @return array{Form, Submission}
     */
    private function placed(): array
    {
        $form = new Form('form');
        $form->changeAvailability(new AvailabilitySettings(maxRegistrations: 10));
        $submission = new Submission($form, 'sub');
        $submission->recordAnswers([], SearchText::none(), AnswerKeys::none());
        $submission->price(1000, 'EUR');
        $submission->awaitPayment();

        return [$form, $submission];
    }

    private function initiator(TestPaymentProvider $provider, RecordingAvailability $availability, Form $form): PaymentInitiator
    {
        $registry = $this->createStub(PaymentProviderRegistryInterface::class);
        $registry->method('get')->willReturn($provider);
        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')->willReturnCallback(static fn (object $message): Envelope => new Envelope($message));
        $capacity = new CapacityService(new InMemoryCapacityCounter());

        $hold = new PaymentHold($this->createStub(SubmissionRepositoryInterface::class), $this->payments, $capacity, reservations: new SubmissionReservations($capacity, new InMemoryReservations(), [$availability]), clock: $this->clock);

        return new PaymentInitiator(
            $registry,
            InMemoryFormPaymentSettings::with($form, new PaymentSettings(PaymentMode::Online, 'test')),
            $hold,
            new PaymentStart($registry, $this->payments, $hold, $this->clock),
            new PaymentReminders($bus),
            new EventDispatcher(),
        );
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Payment;

use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Payment\Application\Mail\PaymentMailTypes;
use Yiggle\Hive\Payment\Application\PaymentCompletionGate;
use Yiggle\Hive\Payment\Application\PaymentInitiatorInterface;
use Yiggle\Hive\Payment\Application\PaymentMethodChoice;
use Yiggle\Hive\Payment\Application\PaymentProviderRegistryInterface;
use Yiggle\Hive\Payment\Application\PaymentReminders;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;
use Yiggle\Hive\Tests\Support\Shared\RecordingBus;

/**
 * Its status processor only reads in-memory payments.
 *
 * @phpstan-require-extends \PHPUnit\Framework\TestCase
 */
trait BuildsPaymentCompletionGate
{
    private function paymentCompletionGate(
        PaymentInitiatorInterface $initiator,
        InMemoryFormPaymentSettings $settings,
        ?SubmissionRepositoryInterface $submissions = null,
        InMemorySubmissionPayments $payments = new InMemorySubmissionPayments(),
    ): PaymentCompletionGate {
        return new PaymentCompletionGate($initiator, $settings, PaymentStatusProcessors::build(
            $submissions ?? $this->createStub(SubmissionRepositoryInterface::class),
            $this->createStub(PaymentProviderRegistryInterface::class),
            $this->createStub(EventDispatcherInterface::class),
            $this->createStub(MessageBusInterface::class),
            $payments,
            new PaymentMailTypes($payments),
        ), new PaymentMethodChoice($settings, PaymentProfiles::charges($settings)), new PaymentReminders(new RecordingBus()));
    }
}

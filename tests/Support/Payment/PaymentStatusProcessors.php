<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Payment;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Discount\Application\DiscountCodeHolds;
use Yiggle\Hive\Ordering\Application\Refund\OrderRefunds;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Payment\Application\Mail\PaymentMailTypes;
use Yiggle\Hive\Payment\Application\OrderPayments;
use Yiggle\Hive\Payment\Application\PaymentFollowUps;
use Yiggle\Hive\Payment\Application\PaymentOutcomes;
use Yiggle\Hive\Payment\Application\PaymentProviderRegistryInterface;
use Yiggle\Hive\Payment\Application\PaymentStatusChange;
use Yiggle\Hive\Payment\Application\PaymentStatusProcessor;
use Yiggle\Hive\Payment\Application\Prepaid\HeldMoney;
use Yiggle\Hive\Payment\Domain\Repository\SubmissionPaymentStoreInterface;
use Yiggle\Hive\Submission\Application\Availability\SubmissionReservations;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * Builds the processor with its collaborators, as the container does.
 */
final class PaymentStatusProcessors
{
    public static function build(
        SubmissionRepositoryInterface $submissions,
        PaymentProviderRegistryInterface $registry,
        EventDispatcherInterface $events,
        MessageBusInterface $bus,
        SubmissionPaymentStoreInterface $payments,
        PaymentMailTypes $mailTypes,
        ?DiscountCodeHolds $discountHolds = null,
        ?OrderRepositoryInterface $orders = null,
        ClockInterface $clock = new NativeClock(),
        ?OrderRefunds $refunds = null,
        ?SubmissionReservations $reservations = null,
    ): PaymentStatusProcessor {
        $orderPayments = new OrderPayments($events, $orders, $refunds, $clock);
        $outcomes = new PaymentOutcomes($events, $bus, $mailTypes, new HeldMoney(discounts: $discountHolds), $reservations);

        return new PaymentStatusProcessor(
            $submissions,
            $registry,
            $payments,
            new PaymentStatusChange($submissions, $payments, $orderPayments, $outcomes, $clock),
            new PaymentFollowUps($payments, $orderPayments, $outcomes, $events),
            $orderPayments,
        );
    }
}

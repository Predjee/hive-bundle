<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Domain\Mail;

use Yiggle\Hive\Form\Domain\Mail\LifecycleMailTypeInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;

/**
 * The paid confirmation is the regular customer mail.
 *
 * @internal
 */
enum StatusMailType: string implements LifecycleMailTypeInterface
{
    /**
     * To a customer an editor filled in the form for.
     */
    case PaymentRequest = 'payment_request';
    case PaymentFailed = 'payment_failed';
    case PaymentReminder = 'payment_reminder';
    case PaymentRefunded = 'payment_refunded';

    public function key(): string
    {
        return $this->value;
    }

    public function isDelayed(): bool
    {
        return $this === self::PaymentReminder;
    }

    public function appliesTo(PaymentStatus $status): bool
    {
        return match ($this) {
            self::PaymentRequest => false,
            self::PaymentFailed => \in_array($status, [PaymentStatus::Failed, PaymentStatus::Cancelled, PaymentStatus::Expired], true),
            self::PaymentReminder => \in_array($status, [PaymentStatus::Open, PaymentStatus::Pending], true),
            self::PaymentRefunded => \in_array($status, [PaymentStatus::Completed, PaymentStatus::Refunded], true),
        };
    }

    /**
     * Whether it asks to pay before any payment was started.
     */
    public function asksBeforeAnyPayment(): bool
    {
        return \in_array($this, [self::PaymentRequest, self::PaymentReminder], true);
    }

    public function isAlwaysOn(): bool
    {
        return $this === self::PaymentRequest;
    }
}

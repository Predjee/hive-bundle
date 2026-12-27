<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe;

use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;

/**
 * What a Checkout Session, with its payment, comes down to.
 *
 * @internal
 */
final class SessionStatus
{
    /**
     * Written on a session the customer went back from, as Stripe only knows that it ended.
     */
    public const string CANCELLED = 'hive_cancelled';

    private function __construct()
    {
    }

    /**
     * @param array<string, mixed> $session
     */
    public static function of(array $session): PaymentStatus
    {
        $metadata = \is_array($session['metadata'] ?? null) ? $session['metadata'] : [];

        return match ($session['status'] ?? null) {
            'complete' => ($session['payment_status'] ?? null) === 'unpaid' ? self::underway($session) : PaymentStatus::Completed,
            'expired' => isset($metadata[self::CANCELLED]) ? PaymentStatus::Cancelled : PaymentStatus::Expired,
            default => PaymentStatus::Open,
        };
    }

    /**
     * A bank transfer or direct debit takes days, and can still fail.
     *
     * @param array<string, mixed> $session
     */
    private static function underway(array $session): PaymentStatus
    {
        $intent = \is_array($session['payment_intent'] ?? null) ? $session['payment_intent'] : [];

        return \in_array($intent['status'] ?? null, ['requires_payment_method', 'canceled'], true) ? PaymentStatus::Failed : PaymentStatus::Pending;
    }
}

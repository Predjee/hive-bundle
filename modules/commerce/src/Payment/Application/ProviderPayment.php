<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * Amounts are in minor units of the payment's currency. `$paid` is what the customer paid, in the currency they paid it
 * in: Hive completes an order only when it covers the payment. Leave it out when your provider does not say.
 *
 * @api
 */
final readonly class ProviderPayment
{
    public function __construct(
        public PaymentStatus $status,
        public int $refundedMinor = 0,
        public int $chargedBackMinor = 0,
        public ?Money $paid = null,
    ) {
        if ($refundedMinor < 0 || $chargedBackMinor < 0) {
            throw new \InvalidArgumentException('Refunded and charged-back amounts cannot be negative.');
        }
        if ($status === PaymentStatus::ChargedBack) {
            throw new \InvalidArgumentException('A chargeback is reported as an amount, not as a status.');
        }
    }

    /**
     * True as well when the provider does not say what was paid.
     */
    public function covers(Money $due): bool
    {
        return $this->paid === null || ($this->paid->currency === $due->currency && $this->paid->minor >= $due->minor);
    }

    /**
     * A paid payment the bank took back is charged back.
     */
    public function effectiveStatus(): PaymentStatus
    {
        $paid = \in_array($this->status, [PaymentStatus::Completed, PaymentStatus::Refunded], true);

        return $paid && $this->chargedBackMinor > 0 ? PaymentStatus::ChargedBack : $this->status;
    }
}

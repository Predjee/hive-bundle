<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;

/**
 * @internal
 */
final readonly class PaymentAttempt
{
    /**
     * @param bool $isNew false for one that another request is starting or started
     */
    public function __construct(
        public SubmissionPayment $payment,
        public bool $isNew,
    ) {
    }
}

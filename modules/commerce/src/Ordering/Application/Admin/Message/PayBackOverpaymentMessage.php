<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Message;

/**
 * @internal
 */
final readonly class PayBackOverpaymentMessage
{
    public function __construct(
        public string $submissionUuid,
        public int $amountMinor,
        public \DateTimeImmutable $paidBackOn,
    ) {
    }
}

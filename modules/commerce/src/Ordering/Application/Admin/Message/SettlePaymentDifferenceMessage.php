<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Message;

/**
 * @internal
 */
final readonly class SettlePaymentDifferenceMessage
{
    public function __construct(
        public string $submissionUuid,
        public string $reason,
        public \DateTimeImmutable $settledOn,
    ) {
    }
}

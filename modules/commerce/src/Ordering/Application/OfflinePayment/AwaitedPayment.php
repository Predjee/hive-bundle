<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\OfflinePayment;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * What an order paid in cash or by transfer still waits for.
 *
 * @internal
 */
final readonly class AwaitedPayment
{
    public function __construct(
        public Money $open,
        public ?\DateTimeImmutable $dueDate,
    ) {
    }
}

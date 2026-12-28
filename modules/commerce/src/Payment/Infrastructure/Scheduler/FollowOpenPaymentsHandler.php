<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Scheduler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Payment\Application\Message\FollowOpenPayments;
use Yiggle\Hive\Payment\Application\PaymentsLeftOpen;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class FollowOpenPaymentsHandler
{
    public function __construct(
        private PaymentsLeftOpen $open,
    ) {
    }

    public function __invoke(FollowOpenPayments $message): void
    {
        $this->open->follow();
    }
}

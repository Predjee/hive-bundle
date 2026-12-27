<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Order;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Shop\Domain\Repository\WithdrawalRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class SettleWithdrawalMessageHandler
{
    public function __construct(
        private WithdrawalRepositoryInterface $withdrawals,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(SettleWithdrawalMessage $message): void
    {
        foreach ($this->withdrawals->ofOrder($message->orderSubmissionUuid) as $withdrawal) {
            $withdrawal->settle($this->clock->now());
        }
    }
}

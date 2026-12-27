<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Psr\Clock\ClockInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Ordering\Application\Refund\RefundedUnitsInterface;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\ReturnRefused;
use Yiggle\Hive\Returns\Domain\ReturnState;
use Yiggle\Hive\Shop\Domain\Repository\WithdrawalRepositoryInterface;

/**
 * A return is done when its money went back, however an editor sent it.
 *
 * @internal
 */
final readonly class MoneyBack
{
    public function __construct(
        private ReturnRepositoryInterface $returns,
        private RefundedUnitsInterface $refunded,
        private WithdrawalRepositoryInterface $withdrawals,
        private ReturnNews $news,
        private ClockInterface $clock,
    ) {
    }

    #[AsEventListener]
    public function refunded(OrderRefundedEvent $event): void
    {
        foreach ($this->returns->ofSubmission($event->order->getSubmission()->getUuid()) as $return) {
            $this->settleWhenPaid($return);
        }
    }

    public function settleWhenPaid(CustomerReturn $return): void
    {
        $refunded = $this->refunded->of($return->getOrder());
        if ($return->getState() === ReturnState::Received && array_all($return->units(), static fn (int $units, int $line): bool => ($refunded[$line] ?? 0) >= $units)) {
            $this->settle($return);
        }
    }

    /**
     * @throws ReturnRefused
     */
    public function settle(CustomerReturn $return): void
    {
        $now = $this->clock->now();
        $this->returns->change($return, static fn () => $return->end(ReturnState::Settled, $now));
        foreach ($this->withdrawals->ofOrder($return->getSubmissionUuid()) as $withdrawal) {
            $withdrawal->settle($now);
        }
        $this->news->tell($return, false);
    }
}

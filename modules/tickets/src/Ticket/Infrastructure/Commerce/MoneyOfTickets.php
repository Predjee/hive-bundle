<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Commerce;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Yiggle\Hive\Ordering\Application\Refund\MoneyOfOrdersInterface;
use Yiggle\Hive\Ordering\Application\Refund\RefundNotPossible;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Application\News\MoneyOfTicketsInterface;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\MoneyBack;

/**
 * @internal
 */
final readonly class MoneyOfTickets implements MoneyOfTicketsInterface
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private MoneyOfOrdersInterface $money,
        private TicketLines $lines,
        private LoggerInterface $logger = new NullLogger(),
    ) {
    }

    #[\Override]
    public function giveBack(SubmissionInterface $submission, array $tickets, string $key): array
    {
        $order = $this->orders->findBySubmission($submission);
        try {
            return $order === null ? [MoneyBack::Nothing, 0] : $this->ofOrder($order, $tickets, $key);
        } catch (RefundNotPossible $refused) {
            $this->logger->warning('Yiggle Hive: the money for a ticket that was called off did not go back.', [
                'submission' => $submission->getUuid(),
                'exception' => $refused,
            ]);

            return [MoneyBack::Failed, 0];
        }
    }

    /**
     * @param list<Ticket> $tickets
     *
     * @return array{MoneyBack, int}
     *
     * @throws RefundNotPossible
     */
    private function ofOrder(OrderInterface $order, array $tickets, string $key): array
    {
        $earlier = $this->money->resume($order, $key);
        if ($earlier !== null) {
            return [self::outcome($order, $earlier->isBack), $earlier->amount->minor];
        }
        $units = $order->getState()->hasRefundableMoney() ? $this->unitsOf($order, $tickets) : [];
        if ($units === []) {
            return [MoneyBack::Nothing, 0];
        }
        $amount = $this->money->worth($order, $units)->minor;

        return $this->money->canGoBack($order) ? [self::outcome($order, $this->money->sendBack($order, $units, $key)), $amount] : [MoneyBack::Failed, $amount];
    }

    private static function outcome(OrderInterface $order, bool $isBack): MoneyBack
    {
        return match (true) {
            $order->getPaymentMethod() === OrderPaymentMethod::Offline => MoneyBack::ByHand,
            $isBack => MoneyBack::Done,
            default => MoneyBack::OnItsWay,
        };
    }

    /**
     * @param list<Ticket> $tickets
     *
     * @return array<int, int> units by position
     */
    private function unitsOf(OrderInterface $order, array $tickets): array
    {
        $left = [];
        foreach ($this->money->itemsOf($order) as $item) {
            if ($item->left > 0 && $item->paid->minor > 0) {
                $left[$item->position] = $item->left;
            }
        }

        return $this->lines->of($order, $tickets, $left);
    }
}

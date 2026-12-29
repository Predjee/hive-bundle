<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Commerce;

use Yiggle\Hive\Ordering\Application\Refund\MoneyOfOrdersInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ticket\Application\Plan\TicketPlan;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\PlannedTicket;

/**
 * Whose money went back, when a part of an order did.
 *
 * @internal
 */
final readonly class GivenBack
{
    public function __construct(
        private TicketLines $lines,
        private TicketPlan $plan,
        private MoneyOfOrdersInterface $money,
    ) {
    }

    /**
     * Where everybody has a row of their own it is known whose line it was. Else only once all of that kind went back.
     *
     * @param list<Ticket> $tickets
     *
     * @return list<Ticket>
     */
    public function among(OrderInterface $order, array $tickets): array
    {
        $soldAs = $this->lines->soldAs($order, $tickets);
        $planned = $this->plan->of($order->getSubmission());
        $left = [];
        foreach ($this->money->itemsOf($order) as $item) {
            $left[$item->position] = $item->left;
        }

        return array_values(array_filter($tickets, static function (Ticket $ticket) use ($order, $soldAs, $planned, $left): bool {
            $row = self::rowOf($order, $planned[$ticket->getPlace() - 1] ?? null);
            $kinds = array_map(static fn (Kind $kind): string => $kind->getId(), $ticket->getKinds());
            $itsOwn = array_filter($soldAs, static fn (string $sold, int $position): bool => \in_array($sold, $kinds, true) && ($row === [] || isset($row[$position])), \ARRAY_FILTER_USE_BOTH);
            // Without a price of its own the ticket goes with whatever that person paid for.
            $paid = array_intersect_key($left, $itsOwn ?: $row);

            return $paid !== [] && array_sum($paid) === 0;
        }));
    }

    /**
     * @return array<int, int> its lines, by position
     */
    private static function rowOf(OrderInterface $order, ?PlannedTicket $planned): array
    {
        $row = $planned?->row;
        $lines = $row === null ? [] : array_filter($order->getLines(), static fn (OrderLineInterface $line): bool => $line->getRow() === $row->number && $line->getGroupKey() === $row->question);

        return array_flip(array_map(static fn (OrderLineInterface $line): int => $line->getPosition(), array_values($lines)));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Commerce;

use Yiggle\Hive\Ordering\Application\Refund\MoneyOfOrdersInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\ProductTicketsRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * Which lines of an order are for which tickets.
 *
 * @internal
 */
final readonly class TicketLines
{
    /**
     * How an order line of the shop names its item.
     */
    private const string SHOP = 'shop:';

    public function __construct(
        private ProductTicketsRepositoryInterface $products,
        private TicketRepositoryInterface $tickets,
        private OccasionRepositoryInterface $occasions,
        private MoneyOfOrdersInterface $money,
    ) {
    }

    /**
     * When the form itself has the price, no line names a ticket: then all of it is for them, once none of them is good any more.
     *
     * @param list<Ticket> $tickets
     *
     * @return array<int, int> units that can go back, by position
     */
    public function of(OrderInterface $order, array $tickets): array
    {
        $all = $this->tickets->ofSubmission($order->getSubmission()->getUuid());
        $soldAs = $this->soldAs($order, $all);
        $left = $this->left($order);
        if ($soldAs === []) {
            return array_all($all, static fn (Ticket $ticket): bool => $ticket->getState() === TicketState::Cancelled) ? $left : [];
        }
        // Who comes at another time than they paid for takes what is left of the times of others.
        usort($tickets, static fn (Ticket $one, Ticket $other): int => $one->isTimeChanged() <=> $other->isTimeChanged());
        $units = [];
        foreach (array_merge(...array_map(static fn (Ticket $ticket): array => array_map(static fn (string $id): array => [$ticket, $id], self::idsOf($ticket)), $tickets)) as [$ticket, $id]) {
            $position = $this->position($soldAs, $id, $ticket, array_filter($left));
            if ($position !== null) {
                --$left[$position];
                $units[$position] = ($units[$position] ?? 0) + 1;
            }
        }

        return $units;
    }

    /**
     * Those of which everything that was paid went back.
     *
     * @param list<Ticket> $tickets
     *
     * @return list<Ticket>
     */
    public function givenBack(OrderInterface $order, array $tickets): array
    {
        $soldAs = $this->soldAs($order, $tickets);
        $left = [];
        foreach ($this->money->itemsOf($order) as $item) {
            if (isset($soldAs[$item->position])) {
                $left[$soldAs[$item->position]] = ($left[$soldAs[$item->position]] ?? 0) + $item->left;
            }
        }

        return array_values(array_filter($tickets, static function (Ticket $ticket) use ($left): bool {
            $paid = array_intersect_key($left, array_flip(array_map(static fn (Kind $kind): string => $kind->getId(), $ticket->getKinds())));

            return $paid !== [] && array_sum($paid) === 0;
        }));
    }

    /**
     * @param array<int, string> $soldAs
     * @param array<int, int>    $free   positions with something left
     */
    private function position(array $soldAs, string $id, Ticket $ticket, array $free): ?int
    {
        $open = array_intersect_key($soldAs, $free);
        $same = array_find_key($open, static fn (string $sold): bool => $sold === $id);
        if ($same !== null || ! $ticket->isTimeChanged() || $id !== $ticket->getSlot()?->getId()) {
            return $same;
        }

        return array_find_key($open, fn (string $sold): bool => $this->occasions->slot($sold)?->getOccasion() === $ticket->getOccasion());
    }

    /**
     * @return array<int, int> units by position
     */
    private function left(OrderInterface $order): array
    {
        $left = [];
        foreach ($this->money->itemsOf($order) as $item) {
            if ($item->left > 0 && $item->paid->minor > 0) {
                $left[$item->position] = $item->left;
            }
        }

        return $left;
    }

    /**
     * What was chosen in a form is the value of the choice; what was bought in the shop is an item.
     *
     * @param list<Ticket> $tickets
     *
     * @return array<int, string> the id of a kind or a time, by position
     */
    private function soldAs(OrderInterface $order, array $tickets): array
    {
        $references = $options = [];
        foreach ($order->getLines() as $line) {
            $references[$line->getPosition()] = (string) $line->getItemReference();
            $options[$line->getPosition()] = (string) $line->getSourceOption();
        }
        $items = array_map(static fn (string $reference): string => substr($reference, \strlen(self::SHOP)), array_filter($references, static fn (string $reference): bool => str_starts_with($reference, self::SHOP)));
        $kinds = $this->products->kindsOf(array_values(array_unique($items)));
        $known = array_merge(...array_map(self::idsOf(...), $tickets));
        $hasOtherTime = array_any($tickets, static fn (Ticket $ticket): bool => $ticket->isTimeChanged());
        $soldAs = array_filter($options, fn (string $option): bool => \in_array($option, $known, true) || ($hasOtherTime && $option !== '' && $this->occasions->slot($option) !== null));
        foreach ($items as $position => $item) {
            if (isset($kinds[$item])) {
                $soldAs[$position] = $kinds[$item]->getId();
            }
        }

        return $soldAs;
    }

    /**
     * @return list<string>
     */
    private static function idsOf(Ticket $ticket): array
    {
        return array_values(array_filter([...array_map(static fn (Kind $kind): string => $kind->getId(), $ticket->getKinds()), $ticket->getSlot()?->getId()]));
    }
}

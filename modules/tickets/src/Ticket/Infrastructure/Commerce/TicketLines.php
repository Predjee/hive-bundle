<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Commerce;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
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
    ) {
    }

    /**
     * When the form itself has the price, no line names a ticket: then all of it is for them, once none of them is good any more.
     *
     * @param list<Ticket>    $tickets
     * @param array<int, int> $left    units that can go back, by position
     *
     * @return array<int, int> units by position
     */
    public function of(OrderInterface $order, array $tickets, array $left): array
    {
        $all = $this->tickets->ofSubmission($order->getSubmission()->getUuid());
        $soldAs = $this->soldAs($order, array_merge(...array_map(self::idsOf(...), $all)));
        if ($soldAs === []) {
            $isAll = array_all($all, static fn (Ticket $ticket): bool => $ticket->getState() === TicketState::Cancelled);

            return $isAll ? $left : [];
        }
        $units = [];
        foreach (array_merge(...array_map(self::idsOf(...), $tickets)) as $id) {
            $position = array_find_key($soldAs, static fn (string $sold, int $position): bool => $sold === $id && ($units[$position] ?? 0) < ($left[$position] ?? 0));
            if ($position !== null) {
                $units[$position] = ($units[$position] ?? 0) + 1;
            }
        }

        return $units;
    }

    /**
     * What was chosen in a form is the value of the choice; what was bought in the shop is an item.
     *
     * @param list<string> $known ids of the kinds and times of the tickets
     *
     * @return array<int, string> the id of a kind or a time, by position
     */
    private function soldAs(OrderInterface $order, array $known): array
    {
        $references = $options = [];
        foreach ($order->getLines() as $line) {
            $references[$line->getPosition()] = (string) $line->getItemReference();
            $options[$line->getPosition()] = (string) $line->getSourceOption();
        }
        $items = array_map(static fn (string $reference): string => substr($reference, \strlen(self::SHOP)), array_filter($references, static fn (string $reference): bool => str_starts_with($reference, self::SHOP)));
        $kinds = $this->products->kindsOf(array_values(array_unique($items)));
        $soldAs = array_filter($options, static fn (string $option): bool => \in_array($option, $known, true));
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

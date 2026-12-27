<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Refund;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;
use Yiggle\Hive\Ordering\Domain\Repository\RefundRepositoryInterface;

/**
 * One row per receipt line (its position), however many order lines its VAT split stored.
 *
 * @phpstan-type RefundRow array{
 *     position: int,
 *     label: string,
 *     quantity: int,
 *     refunded: int,
 *     pending: int,
 *     left: int,
 *     lineIds: list<int>,
 *     paidMinor: int,
 *     isSplit: bool,
 * }
 * @internal
 */
final readonly class RefundableLines
{
    public function __construct(
        private RefundRepositoryInterface $refunds,
    ) {
    }

    /**
     * @return list<RefundRow> in receipt order
     */
    public function rows(OrderInterface $order): array
    {
        $refunds = $this->refunds->forOrder($order);
        $counted = RefundCalculator::refundedQuantities($refunds);
        $done = RefundCalculator::refundedQuantities(array_values(array_filter($refunds, static fn (RefundInterface $refund): bool => $refund->getStatus() === RefundStatus::Refunded)));

        $paid = PaidItems::of($order);
        $positions = $this->itemsByPosition($order);
        $rows = [];
        foreach ($positions as $position => $lines) {
            $ids = array_values(array_filter(array_map(static fn (OrderLineInterface $line): ?int => $line->getId(), $lines), \is_int(...)));
            $quantity = $lines[0]->getQuantity();
            // The lines of one position are refunded together, so any of them tells how many units are gone.
            $gone = max(0, ...array_map(static fn (int $id): int => $counted[$id] ?? 0, $ids));
            $refunded = max(0, ...array_map(static fn (int $id): int => $done[$id] ?? 0, $ids));
            $rows[] = [
                'position' => $position,
                'label' => self::label($lines[0]),
                'quantity' => $quantity,
                'refunded' => $refunded,
                'pending' => $gone - $refunded,
                'left' => max(0, $quantity - $gone),
                'lineIds' => $ids,
                'paidMinor' => array_sum(array_map(static fn (int $id): int => $paid[$id]['grossMinor'], $ids)),
                'isSplit' => self::isSplit($lines[0], $positions),
            ];
        }

        return $rows;
    }

    /**
     * Including what is still on its way to the customer (an extra payment too), in minor units.
     *
     * @return array{refunded: int, pending: int}
     */
    public function amounts(OrderInterface $order): array
    {
        $amounts = [
            'refunded' => 0,
            'pending' => 0,
        ];
        foreach ($this->refunds->forOrder($order) as $refund) {
            match ($refund->getStatus()) {
                RefundStatus::Refunded => $refund->isOfExtraPayment() ? null : $amounts['refunded'] += $refund->getAmountMinor(),
                RefundStatus::Pending => $amounts['pending'] += $refund->getAmountMinor(),
                RefundStatus::Failed => null,
            };
        }

        return $amounts;
    }

    /**
     * @param array<int, int> $perPosition
     * @return array<int, int>
     * @throws RefundNotPossible when a position is not an item of the order
     */
    public function selection(OrderInterface $order, array $perPosition): array
    {
        $items = $this->itemsByPosition($order);
        $selection = [];
        foreach ($perPosition as $position => $quantity) {
            $lines = $items[$position] ?? throw RefundNotPossible::because(RefundNotPossible::UNKNOWN_LINE);
            foreach ($lines as $line) {
                $id = $line->getId() ?? throw RefundNotPossible::because(RefundNotPossible::UNKNOWN_LINE);
                $selection[$id] = $quantity;
            }
        }

        return $selection;
    }

    /**
     * @return array<int, non-empty-list<OrderLineInterface>>
     */
    private function itemsByPosition(OrderInterface $order): array
    {
        $positions = [];
        foreach ($order->getLines() as $line) {
            if ($line->getKind() === OrderLineKind::Item) {
                $positions[$line->getPosition()][] = $line;
            }
        }
        ksort($positions);

        return $positions;
    }

    /**
     * Whether some units of the same item are another line, as they cost something else.
     *
     * @param array<int, non-empty-list<OrderLineInterface>> $positions
     */
    private static function isSplit(OrderLineInterface $line, array $positions): bool
    {
        return $line->getItemReference() !== null && array_any($positions, static fn (array $other): bool => $other[0]->getItemReference() === $line->getItemReference() && $other[0]->getUnitPriceMinor() !== $line->getUnitPriceMinor());
    }

    private static function label(OrderLineInterface $line): string
    {
        return trim(($line->getItemTitle() !== null ? $line->getItemTitle() . ' – ' : '') . $line->getLabel() . ($line->getDescription() !== null ? ': ' . $line->getDescription() : ''));
    }
}

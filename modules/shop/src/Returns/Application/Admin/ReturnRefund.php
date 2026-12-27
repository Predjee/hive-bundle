<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application\Admin;

use Yiggle\Hive\Ordering\Application\Refund\MoneyOfOrdersInterface;
use Yiggle\Hive\Ordering\Application\Refund\RefundableItem;
use Yiggle\Hive\Ordering\Application\Refund\RefundNotPossible;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Returns\Application\ReturnableGoods;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderedGoods;

/**
 * The money of what came back, with what the customer paid beside it, such as the delivery.
 *
 * @internal
 */
final readonly class ReturnRefund
{
    public function __construct(
        private MoneyOfOrdersInterface $orders,
        private OrderedGoods $goods,
        private ReturnableGoods $returnable,
        private MoneyFormatter $money,
    ) {
    }

    public function isPossible(OrderInterface $order): bool
    {
        return $this->orders->canGoBack($order);
    }

    /**
     * @param list<int>|null $with positions besides the goods; null for what goes back by itself: everything when nothing stays with the customer
     *
     * @return array{goods: list<string>, beside: list<array{position: int, label: string, amount: string, chosen: bool}>, amount: string}
     *
     * @throws RefundNotPossible
     */
    public function plan(CustomerReturn $return, ?array $with, string $locale): array
    {
        $order = $return->getOrder();
        $beside = $this->beside($order);
        $with ??= $this->returnable->allCameBack($order) ? array_map(static fn (RefundableItem $item): int => $item->position, $beside) : [];
        $amount = $this->orders->worth($order, $this->units($return, $with));

        return [
            'goods' => $return->texts(),
            'beside' => array_map(fn (RefundableItem $item): array => [
                'position' => $item->position,
                'label' => $item->label,
                'amount' => $this->money->format($item->paid->minor, $item->paid->currency, $locale),
                'chosen' => \in_array($item->position, $with, true),
            ], $beside),
            'amount' => $this->money->format($amount->minor, $amount->currency, $locale),
        ];
    }

    /**
     * @param list<int> $with positions besides the goods
     *
     * @return bool whether the money is back already
     *
     * @throws RefundNotPossible
     */
    public function send(CustomerReturn $return, array $with): bool
    {
        // The return is the key, so a second click or another window never pays twice.
        return $this->orders->sendBack($return->getOrder(), $this->units($return, $with), $return->getId());
    }

    /**
     * @param list<int> $with positions besides the goods
     *
     * @return array<int, int> by position
     */
    private function units(CustomerReturn $return, array $with): array
    {
        $came = $return->units();
        $units = [];
        foreach ($return->getOrder()->getLines() as $line) {
            $number = $came[(int) $line->getId()] ?? 0;
            if ($number > 0) {
                $units[$line->getPosition()] = $number;
            }
        }
        foreach ($this->beside($return->getOrder()) as $item) {
            if (\in_array($item->position, $with, true)) {
                $units[$item->position] = $item->left;
            }
        }

        return $units;
    }

    /**
     * What was paid and cannot be sent back.
     *
     * @return list<RefundableItem>
     */
    private function beside(OrderInterface $order): array
    {
        $goods = array_map(static fn (OrderLineInterface $line): int => $line->getPosition(), $this->goods->linesOf($order));

        return array_values(array_filter($this->orders->itemsOf($order), static fn (RefundableItem $item): bool => $item->left > 0 && $item->paid->minor > 0 && ! \in_array($item->position, $goods, true)));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\UserInterface\Website;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Returns\Application\CustomerReturns;
use Yiggle\Hive\Returns\Application\ReturnInstructions;
use Yiggle\Hive\Returns\Application\ReturnLabels;
use Yiggle\Hive\Returns\Application\ReturnPeriod;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\ReturnReason;
use Yiggle\Hive\Returns\Domain\ReturnState;
use Yiggle\Hive\Shop\Application\Fulfilment\GoodsLeft;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderedGoods;

/**
 * What the page of a return shows.
 *
 * @internal
 */
final readonly class ReturnPageView
{
    public function __construct(
        private CustomerReturns $offered,
        private ReturnRepositoryInterface $returns,
        private ReturnPeriod $period,
        private ReturnInstructions $instructions,
        private ReturnLabels $labels,
        private OrderedGoods $goods,
    ) {
    }

    /**
     * @return list<GoodsLeft>
     */
    public function possible(OrderInterface $order): array
    {
        return $this->offered->possible($order);
    }

    /**
     * @return array<string, mixed>
     */
    public function of(OrderInterface $order, string $locale): array
    {
        return [
            'reference' => $order->getSubmission()->getReference(),
            'goods' => $this->possible($order),
            'excluded' => $this->goods->excludedFromWithdrawal($order),
            'lastDay' => $this->period->lastDay($order),
            'isOver' => ! $this->period->isOpen($order),
            'reasons' => ReturnReason::cases(),
            'freeLabel' => $this->labels->areMade(),
            'returns' => array_map(fn (CustomerReturn $return): array => [
                'return' => $return,
                'instructions' => $return->getState() === ReturnState::Announced ? $this->instructions->of($return, $locale) : null,
            ], array_reverse($this->returns->ofSubmission($order->getSubmission()->getUuid()))),
        ];
    }
}

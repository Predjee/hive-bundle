<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\ReturnedLine;
use Yiggle\Hive\Returns\Domain\ReturnOrigin;
use Yiggle\Hive\Returns\Domain\ReturnRefused;
use Yiggle\Hive\Returns\Domain\ReturnState;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;

/**
 * What happens to a return, from the announcement to the end.
 *
 * @internal
 */
final readonly class Returns
{
    public function __construct(
        private ReturnRepositoryInterface $returns,
        private FulfilmentRepositoryInterface $fulfilments,
        private ReturnableGoods $goods,
        private ReturnLabels $labels,
        private ReturnNews $news,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws ReturnRefused when nothing of it can come back
     */
    public function announce(OrderInterface $order, AnnouncedReturn $said): CustomerReturn
    {
        $fulfilment = $this->fulfilments->ofSubmission($order->getSubmission()->getUuid()) ?? throw ReturnRefused::nothingChosen();
        $return = $this->fulfilments->exclusively($fulfilment, fn (): CustomerReturn => $this->store($order, $said));
        $this->labels->tryFor($return);
        $this->news->tell($return, $said->tellCustomer);

        return $return;
    }

    /**
     * The customer keeps the goods, or they never came; or everything about it is done.
     *
     * @throws ReturnRefused
     */
    public function end(CustomerReturn $return, ReturnState $state, bool $tellCustomer = true): void
    {
        $this->returns->change($return, fn () => $return->end($state, $this->clock->now()));
        if ($state === ReturnState::Cancelled) {
            $this->labels->cancel($return);
        }
        $this->news->tell($return, $tellCustomer);
    }

    private function store(OrderInterface $order, AnnouncedReturn $said): CustomerReturn
    {
        $lines = [];
        foreach ($said->origin === ReturnOrigin::Editor ? $this->goods->of($order) : $this->goods->forCustomer($order) as $left) {
            $units = $said->units === null ? $left->units : max(0, min($left->units, $said->units[$left->id()] ?? 0));
            if ($units > 0) {
                $lines[] = new ReturnedLine($left->id(), $units, $left->line->getLabel(), $left->line->getArticleNumber());
            }
        }
        if ($lines === []) {
            throw ReturnRefused::nothingChosen();
        }
        $earlier = \count($this->returns->ofSubmission($order->getSubmission()->getUuid()));
        $return = new CustomerReturn($order, $earlier, $lines, $said->origin, $this->clock->now())->explain($said->reason, $said->note);
        $this->returns->save($return);

        return $return;
    }
}

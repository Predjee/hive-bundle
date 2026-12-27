<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\ReturnRefused;
use Yiggle\Hive\Shop\Application\Fulfilment\GoodsTraffic;
use Yiggle\Hive\Submission\Application\Availability\SubmissionHoldsInterface;

/**
 * The goods arrived: what can be sold again goes back into the stock, and in the warehouse to where it was.
 *
 * @internal
 */
final readonly class GoodsIn
{
    public function __construct(
        private ReturnRepositoryInterface $returns,
        private SubmissionHoldsInterface $holds,
        private GoodsTraffic $traffic,
        private ReturnNews $news,
        private MoneyBack $money,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param array<int, int> $received by the id of the order line
     * @param array<int, int> $sellable by the id of the order line
     *
     * @throws ReturnRefused
     */
    public function receive(CustomerReturn $return, array $received, array $sellable, bool $tellCustomer = true): void
    {
        $this->returns->change($return, fn () => $return->receive($received, $sellable, $this->clock->now()));
        $order = $return->getOrder();
        $units = $this->byReference($return);
        if ($units !== []) {
            $this->holds->releaseUnits($order->getSubmission(), $units);
            $this->traffic->moved($order, $return->sellable(), true);
        }
        $this->news->tell($return, $tellCustomer);
        $this->money->settleWhenPaid($return);
    }

    /**
     * @return array<string, positive-int>
     */
    private function byReference(CustomerReturn $return): array
    {
        $sellable = $return->sellable();
        $units = [];
        foreach ($return->getOrder()->getLines() as $line) {
            $reference = $line->getItemReference();
            $number = $sellable[(int) $line->getId()] ?? 0;
            if ($reference !== null && $number > 0) {
                $units[$reference] = ($units[$reference] ?? 0) + $number;
            }
        }

        return $units;
    }
}

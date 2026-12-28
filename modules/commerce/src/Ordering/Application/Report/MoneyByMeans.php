<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Report;

use Yiggle\Hive\Ordering\Application\Refund\RefundShare;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ordering\Domain\Repository\RefundRepositoryInterface;

/**
 * Where the money of the sales came in, less what went back the same way, to put beside the statements of the bank and the payment provider.
 *
 * @internal
 */
final readonly class MoneyByMeans
{
    public function __construct(
        private SalesFiguresInterface $figures,
        private RefundRepositoryInterface $refunds,
    ) {
    }

    /**
     * @return iterable<array{string, PaidWith, int}> currency, means and amount in minor units
     */
    public function received(SalesQuestion $question): iterable
    {
        foreach ($this->figures->byMethod($question) as $row) {
            if ($row['method'] === OrderPaymentMethod::Offline) {
                yield [$row['currency'], PaidWith::ByHand, $row['gross']];
                continue;
            }
            yield [$row['currency'], PaidWith::Online, $row['online']];
            yield [$row['currency'], PaidWith::Prepaid, $row['gross'] - $row['online']];
        }
    }

    /**
     * @return iterable<array{string, PaidWith, int}> currency, means and amount in minor units
     */
    public function returned(RefundInterface $refund): iterable
    {
        $currency = $refund->getAmount()->currency;
        $payment = $refund->getPayment();
        if ($payment === null) {
            yield [$currency, PaidWith::ByHand, $refund->getAmountMinor()];

            return;
        }
        // Paid online in full: no need to look at the refunds before it.
        $online = $payment->getAmountMinor() >= $refund->getOrder()->getTotal()->minor ? $refund->getAmountMinor() : RefundShare::ofPayment($refund, $this->refunds->forOrder($refund->getOrder()));
        yield [$currency, PaidWith::Online, $online];
        yield [$currency, PaidWith::Prepaid, $refund->getAmountMinor() - $online];
    }
}

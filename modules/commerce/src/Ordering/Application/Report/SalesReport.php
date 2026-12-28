<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Report;

use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;

/**
 * Adds the figures up per currency: amounts in different money are never one total.
 *
 * @internal
 */
final readonly class SalesReport
{
    public function __construct(
        private SalesFiguresInterface $figures,
        private MoneyByMeans $money,
    ) {
    }

    /**
     * @return list<CurrencySales>
     */
    public function of(SalesQuestion $question): array
    {
        /** @var array<string, CurrencySales> $sales */
        $sales = [];
        foreach ($this->figures->byRate($question) as $row) {
            ($sales[$row['currency']] ??= new CurrencySales($row['currency']))->sold(new RateTotals($row['jurisdiction'], $row['scheme'], $row['ratePpm']), $row['net'], $row['tax']);
        }
        $refunds = $this->figures->refunds($question);
        foreach ($refunds as $refund) {
            $currency = $refund->getAmount()->currency;
            ($sales[$currency] ??= new CurrencySales($currency))->refunded(RefundedRates::of($refund));
        }
        foreach ($this->figures->cancelled($question) as $order) {
            ($sales[$order->getCurrency()] ??= new CurrencySales($order->getCurrency()))->cancelled(RateTotals::ofOrder($order));
        }
        foreach ($this->figures->byForm($question) as $row) {
            ($sales[$row['currency']] ??= new CurrencySales($row['currency']))->from($row['id'], $row['title'], $row['orders'], $row['gross']);
        }
        foreach ($this->figures->chargedBack($question) as $row) {
            ($sales[$row['currency']] ??= new CurrencySales($row['currency']))->chargedBack($row['orders'], $row['gross']);
        }
        ksort($sales);
        if ($question->basis === SalesBasis::Paid) {
            $this->addMeans($sales, $question, $refunds);
        }

        return array_values($sales);
    }

    /**
     * Only for what is paid: an order that is just placed may still be paid in another way, or never.
     *
     * @param array<string, CurrencySales> $sales every currency something was sold or paid back in
     * @param list<RefundInterface> $refunds
     */
    private function addMeans(array $sales, SalesQuestion $question, array $refunds): void
    {
        foreach ($this->money->received($question) as [$currency, $means, $minor]) {
            $sales[$currency]->paidBy($means, $minor);
        }
        foreach ($refunds as $refund) {
            foreach ($this->money->returned($refund) as [$currency, $means, $minor]) {
                $sales[$currency]->paidBy($means, -$minor);
            }
        }
    }
}

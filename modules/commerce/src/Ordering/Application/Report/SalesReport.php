<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Report;

/**
 * Adds the figures up per currency: amounts in different money are never one total.
 *
 * @internal
 */
final readonly class SalesReport
{
    public function __construct(
        private SalesFiguresInterface $figures,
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
        foreach ($this->figures->refunds($question) as $refund) {
            $currency = $refund->getAmount()->currency;
            ($sales[$currency] ??= new CurrencySales($currency))->refunded(RefundedRates::of($refund));
        }
        foreach ($this->figures->byForm($question) as $row) {
            ($sales[$row['currency']] ??= new CurrencySales($row['currency']))->from($row['id'], $row['title'], $row['orders'], $row['gross']);
        }
        foreach ($this->figures->chargedBack($question) as $row) {
            ($sales[$row['currency']] ??= new CurrencySales($row['currency']))->chargedBack($row['orders'], $row['gross']);
        }
        ksort($sales);

        return array_values($sales);
    }
}

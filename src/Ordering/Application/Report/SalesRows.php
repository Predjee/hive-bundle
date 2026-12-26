<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Report;

use Symfony\Component\Intl\Countries;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;
use Yiggle\Hive\Submission\Application\Export\ExportAmount;

/**
 * Every order and refund of a period for the books: a row per rate, without names or addresses of customers.
 *
 * @internal
 */
final readonly class SalesRows
{
    private const string LABEL = 'yiggle_hive.commerce.sales_report.export.';

    private const array COLUMNS = ['date', 'kind', 'number', 'form', 'country', 'company', 'tax_id', 'place', 'rate', 'scheme', 'net', 'tax', 'gross', 'currency', 'payment'];

    public function __construct(
        private SalesFiguresInterface $figures,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<string>
     */
    public function headers(string $locale): array
    {
        return array_map(fn (string $column): string => $this->trans('column.' . $column, $locale), self::COLUMNS);
    }

    /**
     * @return iterable<list<string|int|float|\DateTimeInterface|ExportAmount|null>>
     */
    public function of(SalesQuestion $question, string $locale): iterable
    {
        foreach ($this->figures->orders($question) as $order) {
            $rates = [];
            foreach ($order->getLines() as $line) {
                $rate = RateTotals::of($line);
                ($rates[$rate->key()] ??= $rate)->add($line->getNetMinor(), $line->getTaxMinor());
            }
            $day = $question->basis === SalesBasis::Paid ? $order->getPaidAt() : $order->getPlacedAt();
            yield from $this->rows($order, 'order', $day, $rates, 1, $locale);
        }
        foreach ($this->figures->refunds($question) as $refund) {
            yield from $this->rows($refund->getOrder(), 'refund', $refund->getSettledAt(), RefundedRates::of($refund), -1, $locale);
        }
    }

    /**
     * @param array<string, RateTotals> $rates
     *
     * @return iterable<list<string|int|float|\DateTimeInterface|ExportAmount|null>>
     */
    private function rows(OrderInterface $order, string $kind, ?\DateTimeInterface $day, array $rates, int $sign, string $locale): iterable
    {
        $currency = Currency::of($order->getCurrency());
        $customer = $order->getCustomer();
        foreach ($rates as $rate) {
            yield [
                $day,
                $this->trans('kind.' . $kind, $locale),
                $order->getSubmission()->getReference(),
                $order->getSubmission()->getForm()->getTitle(),
                $customer->country,
                $customer->companyName,
                $customer->taxId,
                self::place($rate->jurisdiction, $locale),
                $rate->ratePpm === null ? null : TaxDecision::percentageOf($rate->ratePpm) . '%',
                $this->trans('scheme.' . ($rate->scheme->value ?? 'none'), $locale),
                new ExportAmount($sign * $rate->net(), $currency),
                new ExportAmount($sign * $rate->tax(), $currency),
                new ExportAmount($sign * $rate->gross(), $currency),
                $currency->code,
                $this->trans('payment.' . $order->getPaymentMethod()->value, $locale),
            ];
        }
    }

    /**
     * `Netherlands`, or `US-CA` with its country's name before it.
     */
    public static function place(?string $jurisdiction, string $locale): ?string
    {
        if ($jurisdiction === null) {
            return null;
        }
        $country = substr($jurisdiction, 0, 2);
        $name = Countries::exists($country) ? Countries::getName($country, $locale) : $country;

        return $jurisdiction === $country ? $name : $name . ' (' . $jurisdiction . ')';
    }

    private function trans(string $key, string $locale): string
    {
        return $this->translator->trans(self::LABEL . $key, [], 'admin', $locale);
    }
}

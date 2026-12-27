<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Report;

/**
 * The sales in one currency.
 *
 * @internal
 */
final class CurrencySales
{
    /**
     * @var array<string, RateTotals>
     */
    private array $rates = [];

    private int $refundedMinor = 0;

    /**
     * @var array{orders: int, gross: int}|null
     */
    private ?array $chargedBack = null;

    /**
     * @var list<array{id: string, title: string, orders: int, gross: int}>
     */
    private array $forms = [];

    public function __construct(
        public readonly string $currency,
    ) {
    }

    public function sold(RateTotals $rate, int $net, int $tax): void
    {
        ($this->rates[$rate->key()] ??= $rate)->add($net, $tax);
    }

    /**
     * @param array<string, RateTotals> $rates
     */
    public function refunded(array $rates): void
    {
        foreach ($rates as $rate) {
            $this->sold(new RateTotals($rate->jurisdiction, $rate->scheme, $rate->ratePpm), -$rate->net(), -$rate->tax());
            $this->refundedMinor += $rate->gross();
        }
    }

    public function chargedBack(int $orders, int $gross): void
    {
        $this->chargedBack = [
            'orders' => $orders,
            'gross' => $gross,
        ];
    }

    public function from(string $formId, string $title, int $orders, int $gross): void
    {
        $this->forms[] = [
            'id' => $formId,
            'title' => $title,
            'orders' => $orders,
            'gross' => $gross,
        ];
    }

    /**
     * @return list<RateTotals> by place, the highest rate first
     */
    public function rates(): array
    {
        $rates = array_values($this->rates);
        usort($rates, static fn (RateTotals $a, RateTotals $b): int => [$a->jurisdiction ?? '~', -(int) $a->ratePpm, $a->scheme->value ?? ''] <=> [$b->jurisdiction ?? '~', -(int) $b->ratePpm, $b->scheme->value ?? '']);

        return $rates;
    }

    /**
     * @return array{orders: int, net: int, tax: int, gross: int, refunded: int, chargedBack: array{orders: int, gross: int}|null, forms: list<array{id: string, title: string, orders: int, gross: int}>}
     */
    public function totals(): array
    {
        $net = array_sum(array_map(static fn (RateTotals $rate): int => $rate->net(), $this->rates));
        $tax = array_sum(array_map(static fn (RateTotals $rate): int => $rate->tax(), $this->rates));

        return [
            'orders' => array_sum(array_column($this->forms, 'orders')),
            'net' => $net,
            'tax' => $tax,
            'gross' => $net + $tax,
            'refunded' => $this->refundedMinor,
            'chargedBack' => $this->chargedBack,
            'forms' => $this->forms,
        ];
    }
}

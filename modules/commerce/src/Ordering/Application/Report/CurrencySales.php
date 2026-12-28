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

    private int $cancelledMinor = 0;

    /**
     * @var array<string, int> less what went back the same way
     */
    private array $means = [];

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
        $this->refundedMinor += $this->takeOff($rates);
    }

    /**
     * @param array<string, RateTotals> $rates
     */
    public function cancelled(array $rates): void
    {
        $this->cancelledMinor += $this->takeOff($rates);
    }

    public function paidBy(PaidWith $means, int $minor): void
    {
        $this->means[$means->value] = ($this->means[$means->value] ?? 0) + $minor;
    }

    /**
     * @param array<string, RateTotals> $rates
     */
    private function takeOff(array $rates): int
    {
        foreach ($rates as $rate) {
            $this->sold(new RateTotals($rate->jurisdiction, $rate->scheme, $rate->ratePpm), -$rate->net(), -$rate->tax());
        }

        return array_sum(array_map(static fn (RateTotals $rate): int => $rate->gross(), $rates));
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
     * @return array{orders: int, net: int, tax: int, gross: int, refunded: int, cancelled: int, means: list<array{key: string, gross: int}>, chargedBack: array{orders: int, gross: int}|null, forms: list<array{id: string, title: string, orders: int, gross: int}>}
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
            'cancelled' => $this->cancelledMinor,
            'means' => array_map(static fn (string $means, int $minor): array => [
                'key' => $means,
                'gross' => $minor,
            ], array_keys(array_filter($this->means)), array_values(array_filter($this->means))),
            'chargedBack' => $this->chargedBack,
            'forms' => $this->forms,
        ];
    }
}

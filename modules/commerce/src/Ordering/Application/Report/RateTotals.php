<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Report;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;

/**
 * What was sold at one rate of one place, less what was paid back of it.
 *
 * @internal
 */
final class RateTotals
{
    private int $net = 0;

    private int $tax = 0;

    /**
     * @param string|null    $jurisdiction null, with the scheme and the rate, for what carries no tax at all
     */
    public function __construct(
        public readonly ?string $jurisdiction,
        public readonly ?TaxScheme $scheme,
        public readonly ?int $ratePpm,
    ) {
    }

    public static function of(OrderLineInterface $line): self
    {
        $decision = $line->getTaxDecision();

        return new self($decision?->jurisdiction->code(), $decision?->scheme, $decision?->ratePpm);
    }

    /**
     * @return array<string, self> what an order sold, by rate
     */
    public static function ofOrder(OrderInterface $order): array
    {
        $rates = [];
        foreach ($order->getLines() as $line) {
            $rate = self::of($line);
            ($rates[$rate->key()] ??= $rate)->add($line->getNetMinor(), $line->getTaxMinor());
        }

        return $rates;
    }

    public function key(): string
    {
        return implode('|', [$this->jurisdiction ?? '', $this->scheme->value ?? '', $this->ratePpm ?? '']);
    }

    public function add(int $net, int $tax): void
    {
        $this->net += $net;
        $this->tax += $tax;
    }

    public function net(): int
    {
        return $this->net;
    }

    public function tax(): int
    {
        return $this->tax;
    }

    public function gross(): int
    {
        return $this->net + $this->tax;
    }
}

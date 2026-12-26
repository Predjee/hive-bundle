<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Report;

use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;

/**
 * Splits a refund over the rates of the lines it pays back.
 *
 * @internal
 */
final class RefundedRates
{
    private function __construct()
    {
    }

    /**
     * @return array<string, RateTotals> by key, in positive amounts
     */
    public static function of(RefundInterface $refund): array
    {
        $lines = [];
        foreach ($refund->getOrder()->getLines() as $line) {
            $lines[(int) $line->getId()] = $line;
        }
        $rates = [];
        foreach ($refund->getLines() as $refunded) {
            $rate = isset($lines[$refunded['line']]) ? RateTotals::of($lines[$refunded['line']]) : new RateTotals(null, null, null);
            $rates[$rate->key()] ??= $rate;
            $rates[$rate->key()]->add($refunded['grossMinor'] - $refunded['taxMinor'], $refunded['taxMinor']);
        }

        return $rates;
    }
}

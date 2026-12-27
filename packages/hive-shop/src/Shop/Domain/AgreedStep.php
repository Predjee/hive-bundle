<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

use Yiggle\Hive\Shop\Domain\Model\SaleValue;

/**
 * What an agreement does to the price from a number of units on.
 *
 * @internal
 */
final readonly class AgreedStep
{
    public function __construct(
        public int $from,
        public SaleValue $value,
    ) {
        if ($from < 1) {
            throw new \InvalidArgumentException('An agreed price starts at one unit or more.');
        }
    }

    /**
     * @param array<string, mixed> $stored
     */
    public static function fromArray(array $stored): self
    {
        return new self((int) $stored['from'], isset($stored['percent']) ? SaleValue::percentOff((int) $stored['percent']) : SaleValue::amount((int) $stored['amount']));
    }

    /**
     * @return array{from: int, percent: int}|array{from: int, amount: int}
     */
    public function toArray(): array
    {
        return $this->value->percent === null ? [
            'from' => $this->from,
            'amount' => (int) $this->value->amountMinor,
        ] : [
            'from' => $this->from,
            'percent' => $this->value->percent,
        ];
    }
}

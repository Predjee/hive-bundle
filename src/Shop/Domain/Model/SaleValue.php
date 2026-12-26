<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * What a sale does to a price: a percentage off, or an amount instead of it.
 *
 * @internal
 */
#[ORM\Embeddable]
final readonly class SaleValue
{
    private function __construct(
        #[ORM\Column(name: 'percent', type: Types::SMALLINT, nullable: true)]
        public ?int $percent,
        #[ORM\Column(name: 'amount_cents', type: Types::INTEGER, nullable: true)]
        public ?int $amountMinor,
    ) {
    }

    public static function percentOff(int $percent): self
    {
        return $percent >= 1 && $percent <= 99 ? new self($percent, null) : throw new \InvalidArgumentException('A sale takes 1 to 99% off.');
    }

    public static function amount(int $minor): self
    {
        return $minor >= 0 ? new self(null, $minor) : throw new \InvalidArgumentException('A price is never below zero.');
    }

    /**
     * Never more than the price itself, so what is cheaper already keeps its price.
     */
    public function of(Money $price): Money
    {
        $minor = $this->percent === null ? (int) $this->amountMinor : intdiv($price->minor * (100 - $this->percent) + 50, 100);

        return new Money(min($price->minor, $minor), $price->currency);
    }

    public function equals(self $other): bool
    {
        return $this->percent === $other->percent && $this->amountMinor === $other->amountMinor;
    }
}

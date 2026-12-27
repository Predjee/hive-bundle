<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * @api
 */
final readonly class ParcelContents
{
    /**
     * @param string             $orderNumber as the customer knows it
     * @param int                $grams       0 when the catalogue does not know
     * @param list<ShippedGoods> $goods
     */
    public function __construct(
        public string $orderNumber,
        public int $grams,
        public array $goods,
    ) {
    }

    public function value(): Money
    {
        return array_reduce($this->goods, static fn (?Money $sum, ShippedGoods $one): Money => $sum === null ? $one->value : new Money($sum->minor + $one->value->minor, $sum->currency)) ?? throw new \LogicException('A parcel holds something.');
    }
}

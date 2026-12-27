<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Yiggle\Hive\Shared\Domain\Joined;

/**
 * Where a customer can collect a parcel.
 *
 * @api
 */
final readonly class PickupPoint
{
    /**
     * @param string   $id     at most 60 characters
     * @param int|null $meters from the customer's address
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $street,
        public string $city,
        public ?int $meters = null,
    ) {
    }

    public function text(): string
    {
        return Joined::with(', ', [$this->name, $this->street, $this->city]);
    }
}

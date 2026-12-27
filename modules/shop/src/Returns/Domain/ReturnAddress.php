<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Domain;

/**
 * Where the goods go, when that is not the address of the business. In the same country.
 *
 * @internal
 */
final readonly class ReturnAddress
{
    public function __construct(
        public string $name,
        public string $street,
        public string $postalCode,
        public string $city,
    ) {
    }

    /**
     * @return array{name: string, street: string, postalCode: string, city: string}
     */
    public function toStore(): array
    {
        return [
            'name' => $this->name,
            'street' => $this->street,
            'postalCode' => $this->postalCode,
            'city' => $this->city,
        ];
    }
}

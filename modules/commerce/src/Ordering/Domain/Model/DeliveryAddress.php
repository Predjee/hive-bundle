<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * Where the goods of an order go when that is not the billing address. Each part is null when the form did not ask it.
 *
 * @api
 */
#[ORM\Embeddable]
final readonly class DeliveryAddress
{
    public const int MAX_NAME_LENGTH = 160;

    public const int MAX_STREET_LENGTH = 160;

    public const int MAX_POSTAL_CODE_LENGTH = 20;

    public const int MAX_CITY_LENGTH = 80;

    public function __construct(
        #[ORM\Column(name: 'name', type: 'string', length: self::MAX_NAME_LENGTH, nullable: true)]
        public ?string $name = null,
        #[ORM\Column(name: 'street', type: 'string', length: self::MAX_STREET_LENGTH, nullable: true)]
        public ?string $street = null,
        #[ORM\Column(name: 'postal_code', type: 'string', length: self::MAX_POSTAL_CODE_LENGTH, nullable: true)]
        public ?string $postalCode = null,
        #[ORM\Column(name: 'city', type: 'string', length: self::MAX_CITY_LENGTH, nullable: true)]
        public ?string $city = null,
        #[ORM\Column(name: 'country', type: 'string', length: 2, nullable: true)]
        public ?string $country = null,
    ) {
        if ($country !== null && preg_match('/^[A-Z]{2}$/D', $country) !== 1) {
            throw new \InvalidArgumentException('A country is a two-letter ISO 3166 code.');
        }
    }

    /**
     * A name alone is no place to deliver to.
     */
    public function isEmpty(): bool
    {
        return $this->street === null && $this->postalCode === null && $this->city === null && $this->country === null;
    }
}

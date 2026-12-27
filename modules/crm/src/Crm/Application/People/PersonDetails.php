<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\People;

/**
 * How to reach somebody, as they say themselves. What is unknown is empty.
 *
 * @api
 */
final readonly class PersonDetails
{
    public const int MAX_NAME_LENGTH = 60;

    public const int MAX_PHONE_LENGTH = 30;

    public const int MAX_STREET_LENGTH = 160;

    public const int MAX_POSTAL_CODE_LENGTH = 20;

    public const int MAX_CITY_LENGTH = 80;

    /**
     * @param string $street  with the number
     * @param string $country two letters, as in ISO 3166
     */
    public function __construct(
        public PersonName $name,
        public string $phone = '',
        public string $street = '',
        public string $postalCode = '',
        public string $city = '',
        public string $country = '',
    ) {
    }

    public function hasAddress(): bool
    {
        return $this->street . $this->postalCode . $this->city !== '';
    }
}

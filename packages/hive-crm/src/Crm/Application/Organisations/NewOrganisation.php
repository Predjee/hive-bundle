<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Organisations;

/**
 * What somebody said about the organisation they are of. At least one number is known: a name alone does not tell which it is.
 *
 * @api
 */
final readonly class NewOrganisation
{
    /**
     * @param string|null $taxId in capitals, without spaces and dots
     * @param string|null $registrationNumber as the chamber of commerce gave it, without spaces and dots
     */
    public function __construct(
        public string $name,
        public ?string $taxId = null,
        public ?string $registrationNumber = null,
    ) {
        if ($name === '' || ($taxId === null && $registrationNumber === null)) {
            throw new \InvalidArgumentException('An organisation has a name and a number.');
        }
    }
}

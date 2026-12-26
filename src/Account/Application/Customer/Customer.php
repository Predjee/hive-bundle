<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

/**
 * Somebody who proved that an address is theirs.
 *
 * @api
 */
final readonly class Customer
{
    /**
     * @param string $contactId the contact that stands for the person
     * @param non-empty-list<string> $contactIds that one, and those that were merged into it
     */
    public function __construct(
        public string $contactId,
        public array $contactIds,
        public string $name,
        public ?string $email,
    ) {
    }
}

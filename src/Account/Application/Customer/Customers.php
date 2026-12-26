<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

use Yiggle\Hive\Crm\Application\Merging\MergedContacts;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;

/**
 * @internal
 */
final readonly class Customers
{
    public function __construct(
        private MergedContacts $merged,
        private PeopleInterface $people,
    ) {
    }

    /**
     * Null when the contact is gone.
     */
    public function ofContact(string $contactId): ?Customer
    {
        $head = $this->merged->headOf($contactId);
        $person = $this->people->find($head);

        return $person === null ? null : new Customer($head, $this->merged->allOf($head), $person->name, $person->email);
    }
}

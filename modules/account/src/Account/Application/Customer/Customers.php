<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\SamePersonInterface;

/**
 * @internal
 */
final readonly class Customers
{
    public function __construct(
        private SamePersonInterface $same,
        private PeopleInterface $people,
    ) {
    }

    /**
     * Null when the contact is gone.
     */
    public function ofContact(string $contactId): ?Customer
    {
        $head = $this->same->headOf($contactId);
        $person = $this->people->find($head);

        return $person === null ? null : new Customer($head, $this->same->allOf($head), $person->name, $person->email);
    }
}

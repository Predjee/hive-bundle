<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

use Yiggle\Hive\Crm\Application\Groups\ContactGroupsInterface;

/**
 * The groups of contacts that who is logged in is in now.
 *
 * @internal
 */
final readonly class GroupsOfCustomer
{
    public function __construct(
        private CurrentCustomerInterface $customer,
        private ContactGroupsInterface $groups,
    ) {
    }

    /**
     * @return list<string> ids, none for somebody who did not log in
     */
    public function ids(): array
    {
        $customer = $this->customer->get();

        return $customer === null ? [] : array_values(array_filter(array_keys($this->groups->names()), fn (string $id): bool => $this->groups->has($id, $customer->contactId)));
    }
}

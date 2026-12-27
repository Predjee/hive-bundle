<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

use Yiggle\Hive\Crm\Application\Groups\ContactGroupsInterface;
use Yiggle\Hive\Shop\Application\Price\BuyerGroupsInterface;

/**
 * Prices are agreed with groups of contacts.
 *
 * @internal
 */
final readonly class CustomerBuyerGroups implements BuyerGroupsInterface
{
    public function __construct(
        private GroupsOfCustomer $mine,
        private ContactGroupsInterface $groups,
    ) {
    }

    #[\Override]
    public function names(): array
    {
        return $this->groups->names();
    }

    #[\Override]
    public function ofVisitor(): array
    {
        return $this->mine->ids();
    }
}

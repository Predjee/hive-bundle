<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

use Yiggle\Hive\Shop\Application\Customer\KnownBuyerInterface;

/**
 * A customer's wish list belongs to their contact.
 *
 * @internal
 */
final readonly class CustomerAsBuyer implements KnownBuyerInterface
{
    public function __construct(
        private CurrentCustomerInterface $customer,
    ) {
    }

    #[\Override]
    public function ids(): array
    {
        $customer = $this->customer->get();

        return $customer === null ? [] : array_values(array_unique([$customer->contactId, ...$customer->contactIds]));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\UserInterface\Website;

use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Account\Application\Customer\CurrentCustomerInterface;
use Yiggle\Hive\Account\Application\Customer\Customer;
use Yiggle\Hive\Account\Application\Customer\Customers;
use Yiggle\Hive\Account\Application\Login\AccountKeys;

/**
 * @internal
 */
final readonly class CustomerByCookie implements CurrentCustomerInterface
{
    public function __construct(
        private RequestStack $requests,
        private AccountCookie $cookie,
        private AccountKeys $keys,
        private Customers $customers,
    ) {
    }

    #[\Override]
    public function get(): ?Customer
    {
        $request = $this->requests->getMainRequest();
        $token = $request === null ? null : $this->cookie->token($request);
        $contactId = $token === null ? null : $this->keys->contactOfVisit($token);

        return $contactId === null ? null : $this->customers->ofContact($contactId);
    }
}

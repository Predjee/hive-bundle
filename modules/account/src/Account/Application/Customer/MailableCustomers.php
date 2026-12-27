<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

use Yiggle\Hive\Crm\Application\Consent\MailConsentsInterface;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Shop\Application\Customer\MailableBuyer;
use Yiggle\Hive\Shop\Application\Customer\MailableBuyersInterface;

/**
 * Contacts who agreed to mailings.
 *
 * @internal
 */
final readonly class MailableCustomers implements MailableBuyersInterface
{
    public function __construct(
        private PeopleInterface $people,
        private MailConsentsInterface $consents,
    ) {
    }

    #[\Override]
    public function find(string $buyerId): ?MailableBuyer
    {
        $email = $this->people->find($buyerId)?->email;

        return $email === null ? null : $this->ofAddress($email);
    }

    #[\Override]
    public function ofAddress(string $email): ?MailableBuyer
    {
        $withdraw = $this->consents->mayBeMailed($email) ? $this->consents->withdrawUrl($email) : null;

        return $withdraw === null ? null : new MailableBuyer($email, $withdraw);
    }
}

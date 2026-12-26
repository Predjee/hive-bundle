<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Customer;

/**
 * @internal
 */
final readonly class NoMailableBuyers implements MailableBuyersInterface
{
    #[\Override]
    public function find(string $buyerId): ?MailableBuyer
    {
        return null;
    }

    #[\Override]
    public function ofAddress(string $email): ?MailableBuyer
    {
        return null;
    }
}

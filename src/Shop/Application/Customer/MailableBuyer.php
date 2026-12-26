<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Customer;

/**
 * A buyer who agreed to get mail that they did not ask for.
 *
 * @api
 */
final readonly class MailableBuyer
{
    /**
     * @param string $withdrawUrl where they stop these mails; a POST there stops them at once
     */
    public function __construct(
        public string $email,
        public string $withdrawUrl,
    ) {
    }
}

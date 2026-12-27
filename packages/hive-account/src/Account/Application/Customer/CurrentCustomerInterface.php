<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

/**
 * Who is looking at the website now. Alias it to a class of your own when your site has its own login: every page and rule of the
 * account then works with that. Its answer is personal, so a page that uses it must not be cached for others.
 *
 * @api
 */
interface CurrentCustomerInterface
{
    /**
     * Null for somebody who did not log in.
     */
    public function get(): ?Customer;
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Customer;

/**
 * Who is looking, when that is known, so a list they keep follows them to another device. The account answers with the contact; alias it to a class
 * of your own when your customers log in somewhere else.
 *
 * @api
 */
interface KnownBuyerInterface
{
    /**
     * Its answer is personal, so it is never asked while a page is made that others see too.
     *
     * @return list<string> their id first, at most 64 characters, then ids they had before; none for somebody who did not log in
     */
    public function ids(): array;
}

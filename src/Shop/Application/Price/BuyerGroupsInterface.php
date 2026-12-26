<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Price;

/**
 * The groups that prices are agreed with, and which of them the visitor is in. The account answers with the groups of contacts; alias it to a
 * class of your own when your customers and their groups live somewhere else.
 *
 * @api
 */
interface BuyerGroupsInterface
{
    /**
     * @return array<string, string> name by id, at most 190 characters each
     */
    public function names(): array;

    /**
     * Its answer is personal, so it is never asked while a page is made that others see too.
     *
     * @return list<string> ids, none for somebody who did not log in
     */
    public function ofVisitor(): array;
}

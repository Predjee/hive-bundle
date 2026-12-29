<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

/**
 * What whoever writes news may do besides telling it.
 *
 * @internal
 */
interface NewsRightsInterface
{
    public function mayCallOff(): bool;

    /**
     * False on a site that takes no payments.
     */
    public function mayGiveBack(): bool;
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

/**
 * The languages catalogue labels and values are kept in, the default first.
 *
 * @internal
 */
interface ContentLocalesInterface
{
    /**
     * @return non-empty-list<string>
     */
    public function all(): array;
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Connection;

/**
 * Which products the bundle's own shop sells, so nobody else is asked about them.
 *
 * @api
 *
 * @use-only
 */
interface SoldHereInterface
{
    /**
     * @param list<string> $productIds
     *
     * @return list<string>
     */
    public function among(array $productIds): array;
}

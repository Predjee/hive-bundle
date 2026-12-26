<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Website;

/**
 * An address only who was given it can open: signed, so nobody finds another by trying ids.
 *
 * @internal
 */
interface SignedPathsInterface
{
    /**
     * Without scheme and host.
     *
     * @param array<string, string> $parameters
     */
    public function path(string $route, array $parameters, int $days): string;

    /**
     * @param string $address path and query, as it was asked for
     */
    public function isOurs(string $address): bool;
}

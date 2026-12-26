<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Customer;

/**
 * What the shop keeps about somebody beside their orders, for a request to see or erase it.
 *
 * @api
 *
 * @use-only
 */
interface KeptForBuyerInterface
{
    /**
     * @param list<string> $ids    as `KnownBuyerInterface` gives them
     * @param list<string> $emails
     *
     * @return array{wishes: list<array<string, string>>, stockAlerts: list<array<string, string>>, reviews: list<array<string, string>>}
     */
    public function export(array $ids, array $emails): array;

    /**
     * A review stays without their name.
     *
     * @param list<string> $ids
     * @param list<string> $emails
     */
    public function erase(array $ids, array $emails): void;
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Feed;

/**
 * What this site sold and another system does not know yet. The shop answers for its own orders.
 *
 * @api
 */
interface UnseenSalesInterface
{
    /**
     * @param string       $source         the system's name
     * @param list<string> $articleNumbers
     *
     * @return array<string, int> units by article number that the system did not know at that moment
     */
    public function unitsUnknownTo(string $source, array $articleNumbers, \DateTimeImmutable $at): array;
}

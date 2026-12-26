<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

/**
 * @api
 *
 * @use-only
 */
interface DeliveriesInterface
{
    /**
     * @param list<string> $submissionUuids
     *
     * @return array<string, Delivery> by submission; one with nothing to deliver is left out
     */
    public function ofSubmissions(array $submissionUuids): array;
}

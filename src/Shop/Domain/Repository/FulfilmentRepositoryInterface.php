<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shop\Domain\Model\Fulfilment;

/**
 * @internal
 */
interface FulfilmentRepositoryInterface
{
    public function ofSubmission(string $submissionUuid): ?Fulfilment;

    /**
     * Stores it at once: an order is placed outside the admin's message bus.
     */
    /**
     * @param list<string> $submissionUuids
     * @return array<string, Fulfilment> by submission
     */
    public function ofSubmissions(array $submissionUuids): array;

    public function start(Fulfilment $fulfilment): void;
}

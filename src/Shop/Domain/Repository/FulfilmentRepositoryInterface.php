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

    public function ofOrder(string $orderId): ?Fulfilment;

    /**
     * @param list<string> $submissionUuids
     * @return array<string, Fulfilment> by submission
     */
    public function ofSubmissions(array $submissionUuids): array;

    /**
     * At once, so what listens to a change finds it stored.
     */
    public function save(Fulfilment $fulfilment): void;
}

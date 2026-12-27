<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Domain\Repository;

use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\Model\ReturnLabel;
use Yiggle\Hive\Returns\Domain\ReturnNotFound;

/**
 * @internal
 */
interface ReturnRepositoryInterface
{
    /**
     * @throws ReturnNotFound
     */
    public function get(string $id): CustomerReturn;

    /**
     * @return list<CustomerReturn> the first one announced first
     */
    public function ofSubmission(string $submissionUuid): array;

    /**
     * What waits for somebody first, then the newest.
     *
     * @return list<CustomerReturn>
     */
    public function latest(int $limit): array;

    /**
     * At once, so what listens to a change finds it stored.
     */
    public function save(CustomerReturn $return): void;

    public function labelOf(CustomerReturn $return): ?ReturnLabel;

    public function keepLabel(ReturnLabel $label): void;

    public function removeLabel(ReturnLabel $label): void;

    /**
     * Read again under a lock, so two windows never take the same goods in twice.
     *
     * @param \Closure(): void $change
     */
    public function change(CustomerReturn $return, \Closure $change): void;
}

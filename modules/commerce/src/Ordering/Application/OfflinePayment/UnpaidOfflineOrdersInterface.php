<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\OfflinePayment;

/**
 * @internal
 */
interface UnpaidOfflineOrdersInterface
{
    /**
     * @return list<string> uuids of the form's completed submissions whose order still waits for its money
     */
    public function unpaidSubmissionsOf(string $formUuid): array;

    /**
     * One query for a page of submissions.
     *
     * @param list<string> $submissionUuids
     *
     * @return list<string> those whose order still waits for its money
     */
    public function unpaidAmong(array $submissionUuids): array;
}

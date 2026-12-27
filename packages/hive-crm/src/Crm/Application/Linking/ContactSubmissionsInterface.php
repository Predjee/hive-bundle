<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking;

use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What somebody sent and ordered.
 *
 * @api
 *
 * @use-only
 */
interface ContactSubmissionsInterface
{
    /**
     * @param list<string> $contactIds of one person
     *
     * @return list<SubmissionInterface> newest first
     */
    public function latestOf(array $contactIds, bool $onlyOrders, int $limit): array;
}

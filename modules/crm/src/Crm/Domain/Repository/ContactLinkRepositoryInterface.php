<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Repository;

use Yiggle\Hive\Crm\Domain\Model\ContactLink;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
interface ContactLinkRepositoryInterface
{
    public function ofSubmission(string $submissionUuid): ?ContactLink;

    public function save(ContactLink $link): void;

    /**
     * @param list<string> $contactIds  of one person
     * @param list<string> $deniedForms uuids
     *
     * @return list<SubmissionInterface> newest first
     */
    public function submissionsOf(array $contactIds, bool $onlyOrders, array $deniedForms, int $page, int $limit): array;

    /**
     * @param list<string> $contactIds  of one person
     * @param list<string> $deniedForms uuids
     */
    public function countOf(array $contactIds, bool $onlyOrders, array $deniedForms): int;

    /**
     * Completed ones no contact is linked to, on forms that make contacts, oldest first, after the given one.
     *
     * @return list<string> uuids
     */
    public function unlinked(?string $after, int $limit): array;
}

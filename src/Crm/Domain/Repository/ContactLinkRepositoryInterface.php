<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Repository;

use Yiggle\Hive\Crm\Domain\Model\ContactLink;
use Yiggle\Hive\Submission\Domain\Model\Submission;

/**
 * @internal
 */
interface ContactLinkRepositoryInterface
{
    public function ofSubmission(string $submissionUuid): ?ContactLink;

    public function save(ContactLink $link): void;

    /**
     * How many submissions the contact sent.
     */
    public function count(string $contactId): int;

    /**
     * @param list<string> $deniedForms uuids
     *
     * @return list<Submission> newest first
     */
    public function submissionsOf(string $contactId, bool $onlyOrders, array $deniedForms, int $page, int $limit): array;

    /**
     * @param list<string> $deniedForms uuids
     */
    public function countOf(string $contactId, bool $onlyOrders, array $deniedForms): int;

    /**
     * Completed ones no contact is linked to, oldest first, after the given one.
     *
     * @return list<string> uuids
     */
    public function unlinked(?string $after, int $limit): array;
}

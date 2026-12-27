<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Repository;

use Yiggle\Hive\Crm\Domain\Model\ContactMerge;

/**
 * @internal
 */
interface ContactMergeRepositoryInterface
{
    public function of(string $contactId): ?ContactMerge;

    /**
     * @param list<string> $contactIds
     *
     * @return list<string> ids of the contacts merged into one of these
     */
    public function mergedInto(array $contactIds): array;

    /**
     * @return array<string, string> the contact each was merged into
     */
    public function all(): array;

    public function add(ContactMerge $merge): void;

    public function remove(ContactMerge $merge): void;
}

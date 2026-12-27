<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Repository;

use Yiggle\Hive\Crm\Domain\Model\ContactNote;

/**
 * @internal
 */
interface ContactNoteRepositoryInterface
{
    public function find(string $id): ?ContactNote;

    /**
     * @param list<string> $contactIds
     *
     * @return list<ContactNote> newest first
     */
    public function ofContacts(array $contactIds): array;

    /**
     * @return list<ContactNote> with a day to come back and not done, the earliest first
     */
    public function toFollowUp(int $limit): array;

    public function add(ContactNote $note): void;

    public function remove(ContactNote $note): void;
}

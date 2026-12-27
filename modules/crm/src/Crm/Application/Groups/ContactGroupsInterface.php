<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Groups;

/**
 * The groups editors made of their contacts, and who is in them now.
 *
 * @api
 *
 * @use-only
 */
interface ContactGroupsInterface
{
    /**
     * @return array<string, string> name by id, in the order of the names
     */
    public function names(): array;

    /**
     * False for a group that no longer exists.
     */
    public function has(string $groupId, string $contactId): bool;
}

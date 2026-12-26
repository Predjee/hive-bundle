<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\People;

/**
 * Which contacts are one person, as editors merged them.
 *
 * @api
 *
 * @use-only
 */
interface SamePersonInterface
{
    /**
     * The contact that stands for the person: itself, or the one it was merged into.
     */
    public function headOf(string $contactId): string;

    /**
     * @return non-empty-list<string> the contact first, then all that were merged into it
     */
    public function allOf(string $contactId): array;
}

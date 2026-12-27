<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Forgetting;

/**
 * Everything that is kept about one person, for a page or a request to see it.
 *
 * @api
 *
 * @use-only
 */
interface PersonalDataExportInterface
{
    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function export(string $contactId): array;
}

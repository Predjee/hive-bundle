<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Layout;

/**
 * @internal
 */
interface InvoiceLayoutAuthorsInterface
{
    /**
     * @param list<int> $userIds
     *
     * @return array<int, string> the name per user id; users that no longer exist are left out
     */
    public function namesOf(array $userIds): array;
}

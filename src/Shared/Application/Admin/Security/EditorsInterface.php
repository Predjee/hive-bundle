<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Security;

/**
 * @internal
 */
interface EditorsInterface
{
    /**
     * Null when nobody is logged in, such as in a command.
     */
    public function current(): ?int;

    /**
     * @param list<int> $userIds
     *
     * @return array<int, string> the name per user id; users that no longer exist are left out
     */
    public function namesOf(array $userIds): array;
}

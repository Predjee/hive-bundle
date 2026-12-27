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
     * Everybody who may log in, for choosing one.
     *
     * @return array<int, string> the name per user id, by name
     */
    public function all(): array;

    /**
     * @param list<int> $userIds
     *
     * @return array<int, string> the name per user id; users that no longer exist are left out
     */
    public function namesOf(array $userIds): array;
}

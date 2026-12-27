<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Domain\Repository;

use Yiggle\Hive\Account\Domain\Model\AccountKey;

/**
 * Each change is saved at once.
 *
 * @internal
 */
interface AccountKeyRepositoryInterface
{
    public function find(string $hash): ?AccountKey;

    public function add(AccountKey $key): void;

    /**
     * @return bool false when somebody else was first, so a link opens one browser only
     */
    public function take(AccountKey $key): bool;

    public function removeExpired(\DateTimeImmutable $now): int;
}

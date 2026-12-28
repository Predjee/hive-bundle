<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\ORM\EntityManagerInterface;

/**
 * For work of several parts, each with a lock of its own: all of it is stored, or nothing.
 *
 * @internal
 */
final class OneTransaction
{
    private function __construct()
    {
    }

    /**
     * An error closes the entity manager, as what it holds was not stored.
     *
     * @template T
     *
     * @param \Closure(): T $do
     *
     * @return T
     */
    public static function run(EntityManagerInterface $em, \Closure $do): mixed
    {
        $connection = $em->getConnection();
        if (! $connection->isTransactionActive() && $connection->getDatabasePlatform() instanceof AbstractMySQLPlatform) {
            // MySQL would show every part what was there when the first one began, and not what others stored while it waited for a lock.
            $connection->executeStatement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        }

        return $em->wrapInTransaction(static fn (): mixed => $do());
    }
}

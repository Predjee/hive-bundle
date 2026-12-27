<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Doctrine;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Changes of one record at the same moment (a double click, two editors, a worker) run one after the other, each from how the
 * one before it left the record.
 *
 * @internal
 */
final class RowLock
{
    private function __construct()
    {
    }

    /**
     * @template T of object
     * @template R
     *
     * @param T              $record
     * @param \Closure(T): R $change
     *
     * @return R
     */
    public static function change(EntityManagerInterface $em, object $record, \Closure $change): mixed
    {
        $connection = $em->getConnection();
        // Not wrapInTransaction(): that closes the entity manager on the refusals the change throws on purpose.
        $connection->beginTransaction();
        try {
            // First, as what is read after it is what the others committed.
            $em->refresh($record, LockMode::PESSIMISTIC_WRITE);
            $result = $change($record);
            $em->flush();
            $connection->commit();

            return $result;
        } catch (\Throwable $exception) {
            $connection->rollBack();

            throw $exception;
        }
    }
}

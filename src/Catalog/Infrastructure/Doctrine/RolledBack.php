<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;

/**
 * Runs a preview: whatever it changes is never flushed, its transaction is always rolled back and every entity is
 * forgotten afterwards, so no row, event, message or route comes from it.
 *
 * @internal
 */
final readonly class RolledBack
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @template T
     *
     * @param \Closure(): T $preview
     *
     * @return T
     */
    public function run(\Closure $preview): mixed
    {
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();
        try {
            return $preview();
        } finally {
            $connection->rollBack();
            $this->entityManager->clear();
        }
    }

    /**
     * After input the save would refuse, so the stored record shows instead of a half change.
     */
    public function forget(): void
    {
        $this->entityManager->clear();
    }
}

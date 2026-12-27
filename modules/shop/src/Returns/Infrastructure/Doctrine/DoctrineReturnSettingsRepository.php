<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Returns\Domain\Model\ReturnSettings;
use Yiggle\Hive\Returns\Domain\Repository\ReturnSettingsRepositoryInterface;

/**
 * @extends ServiceEntityRepository<ReturnSettings>
 *
 * @internal
 */
final class DoctrineReturnSettingsRepository extends ServiceEntityRepository implements ReturnSettingsRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ReturnSettings::class);
    }

    #[\Override]
    public function get(): ReturnSettings
    {
        return $this->find(ReturnSettings::ID) ?? new ReturnSettings();
    }

    #[\Override]
    public function save(ReturnSettings $settings): void
    {
        $this->getEntityManager()->persist($settings);
        $this->getEntityManager()->flush();
    }
}

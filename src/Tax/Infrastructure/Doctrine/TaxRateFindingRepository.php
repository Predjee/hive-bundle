<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Tax\Domain\Model\TaxRateFinding;
use Yiggle\Hive\Tax\Domain\Repository\TaxRateFindingRepositoryInterface;

/**
 * @internal
 *
 * @extends ServiceEntityRepository<TaxRateFinding>
 */
final class TaxRateFindingRepository extends ServiceEntityRepository implements TaxRateFindingRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TaxRateFinding::class);
    }

    #[\Override]
    public function findAll(): array
    {
        return array_values(parent::findBy([], [
            'country' => 'ASC',
            'appliesOn' => 'ASC',
            'id' => 'ASC',
        ]));
    }

    #[\Override]
    public function findById(int $id): ?TaxRateFinding
    {
        return parent::find($id);
    }

    /**
     * So when it was first found stays known.
     */
    #[\Override]
    public function replaceAll(array $findings): void
    {
        $manager = $this->getEntityManager();
        $manager->wrapInTransaction(function () use ($manager, $findings): void {
            $existing = self::byIdentity($this->findAll());
            $wanted = self::byIdentity($findings);
            foreach (array_diff_key($existing, $wanted) as $gone) {
                $manager->remove($gone);
            }
            foreach (array_diff_key($wanted, $existing) as $new) {
                $manager->persist($new);
            }
        });
    }

    /**
     * @param iterable<TaxRateFinding> $findings
     *
     * @return array<string, TaxRateFinding>
     */
    private static function byIdentity(iterable $findings): array
    {
        $byIdentity = [];
        foreach ($findings as $finding) {
            $byIdentity[$finding->identity()] ??= $finding;
        }

        return $byIdentity;
    }
}

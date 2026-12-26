<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Shop\Domain\Model\PriceAgreement;
use Yiggle\Hive\Shop\Domain\Repository\PriceAgreementRepositoryInterface;

/**
 * @extends ServiceEntityRepository<PriceAgreement>
 *
 * @internal
 */
final class DoctrinePriceAgreementRepository extends ServiceEntityRepository implements PriceAgreementRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PriceAgreement::class);
    }

    #[\Override]
    public function get(string $id): ?PriceAgreement
    {
        return $this->find($id);
    }

    #[\Override]
    public function all(): array
    {
        return array_values($this->findBy([], [
            'name' => 'ASC',
            'id' => 'ASC',
        ]));
    }

    #[\Override]
    public function active(string $currency): array
    {
        return array_values($this->findBy([
            'active' => true,
            'currency' => $currency,
        ]));
    }

    #[\Override]
    public function add(PriceAgreement $agreement): void
    {
        $this->getEntityManager()->persist($agreement);
    }

    #[\Override]
    public function remove(PriceAgreement $agreement): void
    {
        $this->getEntityManager()->remove($agreement);
    }
}

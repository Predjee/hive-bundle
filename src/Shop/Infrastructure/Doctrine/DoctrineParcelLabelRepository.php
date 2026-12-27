<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Shop\Domain\Model\ParcelLabel;
use Yiggle\Hive\Shop\Domain\Repository\ParcelLabelRepositoryInterface;

/**
 * @extends ServiceEntityRepository<ParcelLabel>
 *
 * @internal
 */
final class DoctrineParcelLabelRepository extends ServiceEntityRepository implements ParcelLabelRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ParcelLabel::class);
    }

    #[\Override]
    public function ofParcels(array $parcels): array
    {
        $labels = [];
        foreach ($parcels === [] ? [] : $this->findBy([
            'parcel' => $parcels,
        ]) as $label) {
            $labels[$label->getParcel()->getId()] = $label;
        }

        return $labels;
    }

    #[\Override]
    public function known(string $service, string $reference): ?ParcelLabel
    {
        return $this->findOneBy([
            'service' => $service,
            'reference' => $reference,
        ]);
    }

    #[\Override]
    public function save(ParcelLabel $label): void
    {
        $this->getEntityManager()->persist($label);
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function remove(ParcelLabel $label): void
    {
        $this->getEntityManager()->remove($label);
        $this->getEntityManager()->flush();
    }
}

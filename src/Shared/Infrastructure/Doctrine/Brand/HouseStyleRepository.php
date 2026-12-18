<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Doctrine\Brand;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyle;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyleRepositoryInterface;

/**
 * @internal
 */
final readonly class HouseStyleRepository implements HouseStyleRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[\Override]
    public function find(): ?HouseStyle
    {
        return $this->entityManager->find(HouseStyle::class, HouseStyle::ID);
    }

    #[\Override]
    public function add(HouseStyle $houseStyle): void
    {
        $this->entityManager->persist($houseStyle);
    }
}

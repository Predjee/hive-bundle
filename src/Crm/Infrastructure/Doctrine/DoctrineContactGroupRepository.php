<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Crm\Domain\Model\ContactGroup;
use Yiggle\Hive\Crm\Domain\Repository\ContactGroupRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineContactGroupRepository implements ContactGroupRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function get(string $id): ?ContactGroup
    {
        return $this->em->find(ContactGroup::class, $id);
    }

    #[\Override]
    public function all(): array
    {
        return $this->em->getRepository(ContactGroup::class)->findBy([], [
            'name' => 'ASC',
            'id' => 'ASC',
        ]);
    }

    #[\Override]
    public function add(ContactGroup $group): void
    {
        $this->em->persist($group);
    }

    #[\Override]
    public function remove(ContactGroup $group): void
    {
        $this->em->remove($group);
    }
}

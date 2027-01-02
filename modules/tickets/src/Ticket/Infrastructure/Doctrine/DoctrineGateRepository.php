<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Ticket\Domain\Model\Gate;
use Yiggle\Hive\Ticket\Domain\Model\GateMachine;
use Yiggle\Hive\Ticket\Domain\Model\GatePhone;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Repository\GateRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineGateRepository implements GateRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function find(string $id): ?Gate
    {
        return $this->em->find(Gate::class, $id);
    }

    #[\Override]
    public function ofOccasion(Occasion $occasion): array
    {
        return $this->em->getRepository(Gate::class)->findBy([
            'occasion' => $occasion,
        ], [
            'id' => 'ASC',
        ]);
    }

    #[\Override]
    public function phone(string $gateId, string $tokenHash): ?GatePhone
    {
        return $this->em->getRepository(GatePhone::class)->findOneBy([
            'gate' => $gateId,
            'tokenHash' => $tokenHash,
        ]);
    }

    #[\Override]
    public function machines(): array
    {
        return $this->em->getRepository(GateMachine::class)->findBy([], [
            'name' => 'ASC',
            'id' => 'ASC',
        ]);
    }

    #[\Override]
    public function machineWith(string $keyHash): ?GateMachine
    {
        return $this->em->getRepository(GateMachine::class)->findOneBy([
            'keyHash' => $keyHash,
        ]);
    }

    #[\Override]
    public function withMachine(GateMachine $machine): array
    {
        /** @var list<Gate> */
        return $this->em->createQuery('SELECT g FROM ' . Gate::class . ' g WHERE :machine MEMBER OF g.machines ORDER BY g.id')
            ->setParameter('machine', $machine)
            ->getResult();
    }

    #[\Override]
    public function add(Gate|GateMachine|GatePhone $record): void
    {
        $this->em->persist($record);
    }

    #[\Override]
    public function remove(Gate|GateMachine|GatePhone $record): void
    {
        $this->em->remove($record);
    }

    #[\Override]
    public function flush(): void
    {
        $this->em->flush();
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Doctrine;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\RowLock;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineOccasionRepository implements OccasionRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function find(string $id): ?Occasion
    {
        return $this->em->find(Occasion::class, $id);
    }

    #[\Override]
    public function all(): array
    {
        return $this->em->getRepository(Occasion::class)->findBy([], [
            'title' => 'ASC',
            'id' => 'ASC',
        ]);
    }

    #[\Override]
    public function kind(string $id): ?Kind
    {
        return $this->em->find(Kind::class, $id);
    }

    #[\Override]
    public function slot(string $id): ?TimeSlot
    {
        return $this->em->find(TimeSlot::class, $id);
    }

    #[\Override]
    public function slots(Occasion $occasion, \DateTimeImmutable $after, ?\DateTimeImmutable $before = null): array
    {
        $query = $this->em->createQueryBuilder()
            ->select('slot')
            ->from(TimeSlot::class, 'slot')
            ->where('slot.occasion = :occasion')
            ->andWhere('slot.endsAt > :after')
            ->orderBy('slot.startsAt')
            ->addOrderBy('slot.endsAt')
            ->setParameter('occasion', $occasion)
            ->setParameter('after', $after);
        if ($before !== null) {
            $query->andWhere('slot.startsAt < :before')->setParameter('before', $before);
        }

        /** @var list<TimeSlot> */
        return $query->getQuery()->getResult();
    }

    #[\Override]
    public function ofThese(Occasion $occasion, array $ids): array
    {
        /** @var list<string> $slots */
        $slots = $ids === [] ? [] : $this->em->createQuery('SELECT slot.id FROM ' . TimeSlot::class . ' slot WHERE slot.occasion = :occasion AND slot.id IN (:ids)')
            ->setParameter('occasion', $occasion)
            ->setParameter('ids', $ids)
            ->getSingleColumnResult();

        return [...$slots, ...array_values(array_intersect(array_map(static fn (Kind $kind): string => $kind->getId(), $occasion->getKinds()), $ids))];
    }

    #[\Override]
    public function readAgain(Occasion|TimeSlot $record): void
    {
        $this->em->wrapInTransaction(fn () => $this->em->refresh($record, LockMode::PESSIMISTIC_READ));
    }

    #[\Override]
    public function add(Occasion|TimeSlot $record): void
    {
        $this->em->persist($record);
    }

    #[\Override]
    public function remove(Occasion|TimeSlot $record): void
    {
        $this->em->remove($record);
    }

    #[\Override]
    public function exclusively(Kind|TimeSlot $record, \Closure $change): mixed
    {
        return RowLock::change($this->em, $record, static fn (): mixed => $change());
    }
}

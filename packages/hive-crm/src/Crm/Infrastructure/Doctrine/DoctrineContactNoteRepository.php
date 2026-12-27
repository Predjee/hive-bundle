<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Crm\Domain\Model\ContactNote;
use Yiggle\Hive\Crm\Domain\Repository\ContactNoteRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineContactNoteRepository implements ContactNoteRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function find(string $id): ?ContactNote
    {
        return $this->em->find(ContactNote::class, $id);
    }

    #[\Override]
    public function ofContacts(array $contactIds): array
    {
        return array_values($this->em->getRepository(ContactNote::class)->findBy([
            'contactId' => $contactIds,
        ], [
            'writtenAt' => 'DESC',
            'id' => 'DESC',
        ]));
    }

    #[\Override]
    public function toFollowUp(int $limit): array
    {
        /** @var list<ContactNote> $notes */
        $notes = $this->em->createQueryBuilder()
            ->select('note')
            ->from(ContactNote::class, 'note')
            ->andWhere('note.dueOn IS NOT NULL')
            ->andWhere('note.doneAt IS NULL')
            ->orderBy('note.dueOn', 'ASC')
            ->addOrderBy('note.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $notes;
    }

    #[\Override]
    public function add(ContactNote $note): void
    {
        $this->em->persist($note);
    }

    #[\Override]
    public function remove(ContactNote $note): void
    {
        $this->em->remove($note);
    }
}

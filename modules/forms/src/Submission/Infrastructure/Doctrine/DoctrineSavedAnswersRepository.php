<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Submission\Domain\Model\SavedAnswers;
use Yiggle\Hive\Submission\Domain\Repository\SavedAnswersRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineSavedAnswersRepository implements SavedAnswersRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function find(string $hash): ?SavedAnswers
    {
        return $this->em->find(SavedAnswers::class, $hash);
    }

    #[\Override]
    public function add(SavedAnswers $answers): void
    {
        $this->em->persist($answers);
        $this->em->flush();
    }

    #[\Override]
    public function removeExpired(\DateTimeImmutable $now): int
    {
        $removed = $this->em->createQuery('DELETE FROM ' . SavedAnswers::class . ' saved WHERE saved.expiresAt <= :now')
            ->setParameter('now', $now)
            ->execute();

        return \is_int($removed) ? $removed : 0;
    }
}

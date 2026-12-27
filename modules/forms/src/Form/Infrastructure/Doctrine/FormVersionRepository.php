<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\FormVersion;
use Yiggle\Hive\Form\Domain\Repository\FormVersionRepositoryInterface;

/**
 * @internal
 */
final readonly class FormVersionRepository implements FormVersionRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[\Override]
    public function latest(FormInterface $form): ?FormVersion
    {
        $added = array_filter(
            $this->entityManager->getUnitOfWork()->getScheduledEntityInsertions(),
            static fn (object $entity): bool => $entity instanceof FormVersion && $entity->getForm()->getUuid() === $form->getUuid(),
        );
        $latest = end($added);

        return $latest instanceof FormVersion ? $latest : $this->entityManager->getRepository(FormVersion::class)->findOneBy([
            'form' => $form->getUuid(),
        ], [
            'number' => 'DESC',
        ]);
    }

    #[\Override]
    public function find(FormInterface $form, int $number): ?FormVersion
    {
        return $this->entityManager->getRepository(FormVersion::class)->findOneBy([
            'form' => $form->getUuid(),
            'number' => $number,
        ]);
    }

    #[\Override]
    public function of(FormInterface $form): array
    {
        return $this->entityManager->getRepository(FormVersion::class)->findBy([
            'form' => $form->getUuid(),
        ], [
            'number' => 'DESC',
        ]);
    }

    #[\Override]
    public function add(FormVersion $version): void
    {
        $this->entityManager->persist($version);
    }

    #[\Override]
    public function forgetBefore(FormInterface $form, int $number): void
    {
        $this->entityManager->createQueryBuilder()
            ->delete(FormVersion::class, 'version')
            ->where('version.form = :form')
            ->andWhere('version.number < :number')
            ->setParameter('form', $form->getUuid())
            ->setParameter('number', $number)
            ->getQuery()
            ->execute();
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Crm\Application\Linking\ContactSubmissionsInterface;
use Yiggle\Hive\Crm\Domain\Model\ContactLink;
use Yiggle\Hive\Crm\Domain\Model\FormWithoutContacts;
use Yiggle\Hive\Crm\Domain\Repository\ContactLinkRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * @internal
 */
final readonly class DoctrineContactLinkRepository implements ContactLinkRepositoryInterface, ContactSubmissionsInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function ofSubmission(string $submissionUuid): ?ContactLink
    {
        return $this->em->find(ContactLink::class, $submissionUuid);
    }

    #[\Override]
    public function save(ContactLink $link): void
    {
        $this->em->persist($link);
        $this->em->flush();
    }

    #[\Override]
    public function submissionsOf(array $contactIds, bool $onlyOrders, array $deniedForms, int $page, int $limit): array
    {
        /** @var list<SubmissionInterface> $submissions */
        $submissions = $this->sent($contactIds, $onlyOrders, $deniedForms)
            ->select('submission', 'form')
            ->orderBy('submission.createdAt', 'DESC')
            ->addOrderBy('submission.uuid', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $submissions;
    }

    #[\Override]
    public function countOf(array $contactIds, bool $onlyOrders, array $deniedForms): int
    {
        return (int) $this->sent($contactIds, $onlyOrders, $deniedForms)->select('COUNT(submission.uuid)')->getQuery()->getSingleScalarResult();
    }

    #[\Override]
    public function unlinked(?string $after, int $limit): array
    {
        $query = $this->em->createQueryBuilder()
            ->select('submission.uuid')
            ->from(SubmissionInterface::class, 'submission')
            ->andWhere('submission.progress.status = :completed')
            ->andWhere('NOT EXISTS (SELECT 1 FROM ' . ContactLink::class . ' link WHERE link.submission = submission)')
            ->andWhere('NOT EXISTS (SELECT 1 FROM ' . FormWithoutContacts::class . ' without WHERE without.form = submission.form)')
            ->setParameter('completed', SubmissionStatus::Completed->value)
            ->orderBy('submission.uuid', 'ASC')
            ->setMaxResults($limit);
        if ($after !== null) {
            $query->andWhere('submission.uuid > :after')->setParameter('after', $after);
        }

        return array_column($query->getQuery()->getArrayResult(), 'uuid');
    }

    /**
     * @param list<string> $contactIds
     * @param list<string> $deniedForms
     */
    private function sent(array $contactIds, bool $onlyOrders, array $deniedForms): QueryBuilder
    {
        $query = $this->em->createQueryBuilder()
            ->from(SubmissionInterface::class, 'submission')
            ->join('submission.form', 'form')
            ->join(ContactLink::class, 'link', 'WITH', 'link.submission = submission')
            ->andWhere('link.contactId IN (:contacts)')
            ->setParameter('contacts', $contactIds);
        if ($onlyOrders) {
            $query->andWhere('EXISTS (SELECT 1 FROM ' . OrderInterface::class . ' o WHERE o.submission = submission)');
        }
        if ($deniedForms !== []) {
            $query->andWhere('form.uuid NOT IN (:denied)')->setParameter('denied', $deniedForms);
        }

        return $query;
    }

    #[\Override]
    public function latestOf(array $contactIds, bool $onlyOrders, int $limit): array
    {
        return $this->submissionsOf($contactIds, $onlyOrders, [], 1, $limit);
    }
}

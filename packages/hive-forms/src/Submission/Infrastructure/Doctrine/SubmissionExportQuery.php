<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Infrastructure\Doctrine;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Form\Domain\Definition\FormDefinition;
use Yiggle\Hive\Submission\Application\Export\SubmissionExportFilter;
use Yiggle\Hive\Submission\Application\Export\SubmissionExportSourceInterface;
use Yiggle\Hive\Submission\Domain\Model\FormDefinitionRecord;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * The submissions of a form as the CSV and XLSX export reads them: in batches, with the definitions they answered.
 *
 * @internal
 */
final readonly class SubmissionExportQuery implements SubmissionExportSourceInterface
{
    private const int EXPORT_BATCH = 200;

    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    /**
     * By (createdAt, uuid) instead of an offset, so every batch costs one indexed query; each batch is detached before
     * the next is loaded.
     *
     * @return iterable<list<SubmissionInterface>>
     * @internal port of the CSV export, not part of the repository's public API
     */
    public function batchesForExport(string $formUuid, SubmissionExportFilter $filter): iterable
    {
        $em = $this->em;
        $after = null;

        do {
            $batch = $this->exportBatchAfter($formUuid, $filter, $after);
            if ($batch === []) {
                return;
            }

            yield $batch;

            $last = $batch[array_key_last($batch)];
            $after = [$last->getCreatedAt(), $last->getUuid()];
            foreach ($batch as $submission) {
                $em->detach($submission);
            }
        } while (\count($batch) === self::EXPORT_BATCH);
    }

    /**
     * @return list<FormDefinition>
     *
     * @internal port of the CSV export, not part of the repository's public API
     */
    public function definitionsForExport(string $formUuid, SubmissionExportFilter $filter): array
    {
        $hashes = $this->exportQuery($formUuid, $filter)
            ->select('DISTINCT IDENTITY(s.definition)')
            ->andWhere('s.definition IS NOT NULL')
            ->getQuery()
            ->getSingleColumnResult();
        if ($hashes === []) {
            return [];
        }

        $records = $this->em->createQueryBuilder()
            ->select('d')
            ->from(FormDefinitionRecord::class, 'd')
            ->where('d.hash IN (:hashes)')
            ->setParameter('hashes', $hashes)
            ->orderBy('d.createdAt', 'DESC')
            ->addOrderBy('d.hash', 'ASC')
            ->getQuery()
            ->getResult();

        return array_map(static fn (FormDefinitionRecord $record): FormDefinition => $record->definition(), $records);
    }

    /**
     * @param array{\DateTimeImmutable, string}|null $after
     *
     * @return list<SubmissionInterface>
     */
    private function exportBatchAfter(string $formUuid, SubmissionExportFilter $filter, ?array $after): array
    {
        $qb = $this->exportQuery($formUuid, $filter)
            ->orderBy('s.createdAt', 'ASC')
            ->addOrderBy('s.uuid', 'ASC')
            ->setMaxResults(self::EXPORT_BATCH);

        if ($after !== null) {
            $qb->andWhere('s.createdAt > :afterCreated OR (s.createdAt = :afterCreated AND s.uuid > :afterUuid)')
                ->setParameter('afterCreated', $after[0], Types::DATETIME_IMMUTABLE)
                ->setParameter('afterUuid', $after[1]);
        }

        return $qb->getQuery()->getResult();
    }

    private function exportQuery(string $formUuid, SubmissionExportFilter $filter): QueryBuilder
    {
        $qb = $this->em->createQueryBuilder()->select('s')->from(Submission::class, 's')
            ->andWhere('IDENTITY(s.form) = :formUuid')
            ->setParameter('formUuid', $formUuid);

        if ($filter->from !== null) {
            $qb->andWhere('s.createdAt >= :from')->setParameter('from', $filter->from);
        }
        if ($filter->until !== null) {
            $qb->andWhere('s.createdAt < :until')->setParameter('until', $filter->until);
        }
        if ($filter->statuses !== []) {
            $qb->andWhere('s.progress.status IN (:statuses)')
                ->setParameter('statuses', array_map(static fn (SubmissionStatus $status): string => $status->value, $filter->statuses));
        }
        if ($filter->minTotalMinor !== null) {
            $qb->andWhere('COALESCE(s.price.totalMinor, 0) >= :minTotal')->setParameter('minTotal', $filter->minTotalMinor);
        }
        if ($filter->maxTotalMinor !== null) {
            $qb->andWhere('COALESCE(s.price.totalMinor, 0) <= :maxTotal')->setParameter('maxTotal', $filter->maxTotalMinor);
        }

        return $qb;
    }
}

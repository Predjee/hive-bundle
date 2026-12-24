<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Infrastructure\Doctrine;

use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Expr\Andx;
use Doctrine\ORM\Query\Expr\Comparison;
use Doctrine\ORM\Query\Expr\Orx;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminQueryInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionListFilter;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionReference;

/**
 * The submissions of a form as the admin's inbox lists them: a page, searched and filtered, and the count per view.
 *
 * @internal
 */
final readonly class SubmissionAdminListQuery implements SubmissionAdminQueryInterface
{
    private const int MAX_SEARCH_WORDS = 5;

    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    /**
     * The search matches the reference or any answer as the editor reads it.
     *
     * @return array{items: list<SubmissionInterface>, total: int}
     */
    public function findPageForForm(string $formUuid, int $page, int $limit, ?string $search, SubmissionListFilter $filter = new SubmissionListFilter()): array
    {
        $qb = $this->queryForForm($formUuid, $search, $filter);
        if ($qb === null) {
            return [
                'items' => [],
                'total' => 0,
            ];
        }

        $total = (int) (clone $qb)->select('COUNT(s.uuid)')->getQuery()->getSingleScalarResult();

        $items = $qb->orderBy('s.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return [
            'items' => $items,
            'total' => $total,
        ];
    }

    /**
     * @template K of array-key
     *
     * @param array<K, SubmissionListFilter> $filters
     *
     * @return array<K, int>
     *
     * @internal port of the admin inbox counts, not part of the repository's public API
     */
    public function countsForForm(string $formUuid, ?string $search, array $filters): array
    {
        $qb = $this->searchForForm($formUuid, $search);
        $selects = [];
        foreach (array_values($filters) as $index => $filter) {
            if ($filter->matchesNothing()) {
                continue;
            }
            $condition = $this->filterCondition($qb, $filter, 'f' . $index . '_');
            $selects['c' . $index] = $condition === null ? 'COUNT(s.uuid)' : 'SUM(CASE WHEN ' . $condition . ' THEN 1 ELSE 0 END)';
        }
        $row = [];
        if ($selects !== []) {
            $qb->select(implode(', ', array_map(static fn (string $select, string $alias): string => $select . ' AS ' . $alias, $selects, array_keys($selects))));
            $row = $qb->getQuery()->getSingleResult(AbstractQuery::HYDRATE_SCALAR);
        }

        $counts = [];
        $index = 0;
        foreach ($filters as $key => $filter) {
            $counts[$key] = (int) ($row['c' . $index++] ?? 0);
        }

        return $counts;
    }

    private static function like(string $value): string
    {
        return '%' . addcslashes($value, '%_\\') . '%';
    }

    /**
     * Null when the filter can match nothing, so no query runs with an empty IN list.
     */
    private function queryForForm(string $formUuid, ?string $search, SubmissionListFilter $filter): ?QueryBuilder
    {
        if ($filter->matchesNothing()) {
            return null;
        }

        $qb = $this->searchForForm($formUuid, $search);
        $condition = $this->filterCondition($qb, $filter, '');

        return $condition === null ? $qb : $qb->andWhere($condition);
    }

    /**
     * So "Anna de Vries" finds a first and a last name stored apart.
     */
    private function searchForForm(string $formUuid, ?string $search): QueryBuilder
    {
        $qb = $this->em->createQueryBuilder()->select('s')->from(Submission::class, 's')
            ->andWhere('IDENTITY(s.form) = :formUuid')
            ->setParameter('formUuid', $formUuid);

        foreach (array_slice(preg_split('/\s+/u', mb_strtolower(trim($search ?? '')), -1, \PREG_SPLIT_NO_EMPTY) ?: [], 0, self::MAX_SEARCH_WORDS) as $index => $word) {
            $matches = $qb->expr()->orX(new Comparison('s.answers.searchText', 'LIKE', ':word' . $index));
            $reference = SubmissionReference::normalize($word);
            if ($reference !== null) {
                $matches->add(new Comparison('s.reference', '=', ':reference' . $index));
                $qb->setParameter('reference' . $index, $reference);
            }
            $qb->andWhere($matches)->setParameter('word' . $index, self::like($word));
        }

        return $qb;
    }

    /**
     * Null when it filters nothing.
     */
    private function filterCondition(QueryBuilder $qb, SubmissionListFilter $filter, string $prefix): ?Andx
    {
        $condition = $qb->expr()->andX();
        if ($filter->uuids !== null) {
            $condition->add($qb->expr()->in('s.uuid', ':' . $prefix . 'uuids'));
            $qb->setParameter($prefix . 'uuids', $filter->uuids);
        }
        if ($filter->statuses !== []) {
            $condition->add($qb->expr()->in('s.progress.status', ':' . $prefix . 'statuses'));
            $qb->setParameter($prefix . 'statuses', $filter->statuses);
        }
        $this->addPeriod($qb, $condition, $filter, $prefix);
        if ($filter->handled !== null) {
            $condition->add($this->handledCondition($qb, $filter->handled, $filter->stillToDo, $prefix));
        }
        $this->addAnswers($qb, $condition, $filter, $prefix);

        return $condition->count() === 0 ? null : $condition;
    }

    private function addPeriod(QueryBuilder $qb, Andx $condition, SubmissionListFilter $filter, string $prefix): void
    {
        if ($filter->period->from !== null) {
            $condition->add(new Comparison('s.createdAt', Comparison::GTE, ':' . $prefix . 'from'));
            $qb->setParameter($prefix . 'from', $filter->period->from);
        }
        if ($filter->period->until !== null) {
            $condition->add(new Comparison('s.createdAt', Comparison::LT, ':' . $prefix . 'until'));
            $qb->setParameter($prefix . 'until', $filter->period->until);
        }
    }

    /**
     * @param list<string> $stillToDo
     */
    private function handledCondition(QueryBuilder $qb, bool $handled, array $stillToDo, string $prefix): Comparison|Andx|Orx
    {
        $marked = new Comparison('s.followUp.handledAt', $handled ? 'IS NOT' : 'IS', 'NULL');
        if ($stillToDo === []) {
            return $marked;
        }
        $qb->setParameter($prefix . 'stillToDo', $stillToDo);

        return $handled
            ? $qb->expr()->andX($marked, $qb->expr()->notIn('s.uuid', ':' . $prefix . 'stillToDo'))
            : $qb->expr()->orX($marked, $qb->expr()->in('s.uuid', ':' . $prefix . 'stillToDo'));
    }

    private function addAnswers(QueryBuilder $qb, Andx $condition, SubmissionListFilter $filter, string $prefix): void
    {
        $index = 0;
        foreach ($filter->answers as $question => $values) {
            ++$index;
            $anyOf = $qb->expr()->orX();
            foreach ($values as $valueIndex => $value) {
                $parameter = $prefix . 'answer' . $index . '_' . $valueIndex;
                $anyOf->add(new Comparison('s.answers.answerKeys', 'LIKE', ':' . $parameter));
                $qb->setParameter($parameter, self::like(AnswerKeys::needle($question, $value)));
            }
            $condition->add($anyOf);
        }
    }
}

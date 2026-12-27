<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Catalog\Application\Fit\FinderAnswer;
use Yiggle\Hive\Catalog\Application\Fit\FinderQuestion;
use Yiggle\Hive\Catalog\Application\Fit\NumberSpan;
use Yiggle\Hive\Catalog\Application\Fit\Subject;
use Yiggle\Hive\Catalog\Application\Fit\SubjectSearch;
use Yiggle\Hive\Catalog\Application\Fit\SubjectsInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\Completeness;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ValueKey;
use Yiggle\Hive\Catalog\Domain\Model\ValueRow;

/**
 * The database narrows by every answer at once, so no list of ids travels, however many products there are.
 *
 * @internal
 */
final readonly class DoctrineSubjects implements SubjectsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[\Override]
    public function values(SubjectSearch $search, FinderQuestion $question): array
    {
        $having = $this->withValue($this->answered($search), 'value', $question);
        $query = match ($question->kept) {
            StorageKind::Option => $this->choices($having),
            StorageKind::Boolean => $having->select('DISTINCT value.booleanValue AS found')->andWhere('value.booleanValue IS NOT NULL'),
            StorageKind::Integer => $having->select('DISTINCT value.integerValue AS found')->andWhere('value.integerValue IS NOT NULL'),
            default => $having->select('DISTINCT value.stringValue AS found')->andWhere('value.stringValue IS NOT NULL'),
        };

        return array_values(array_map(static fn (array $row): string => \is_bool($row['found']) ? ($row['found'] ? '1' : '0') : (string) $row['found'], $query->getQuery()->getArrayResult()));
    }

    #[\Override]
    public function spans(SubjectSearch $search, FinderQuestion $question): array
    {
        $rows = $this->withSpan($this->answered($search), 'value', $question)
            ->select('DISTINCT valueFrom.integerValue AS first', 'valueTo.integerValue AS last')
            ->getQuery()
            ->getArrayResult();

        return array_values(array_map(static fn (array $row): NumberSpan => new NumberSpan($row['first'], $row['last']), $rows));
    }

    #[\Override]
    public function areSeveral(SubjectSearch $search): bool
    {
        return \count($this->answered($search)->select('DISTINCT product.id AS id')->setMaxResults(2)->getQuery()->getArrayResult()) > 1;
    }

    #[\Override]
    public function find(SubjectSearch $search, int $limit): array
    {
        return self::subjects($this->answered($search), $limit);
    }

    #[\Override]
    public function named(SubjectSearch $search, array $ids, int $limit): array
    {
        return $ids === [] ? [] : self::subjects($this->shown($search)->andWhere('product.id IN (:ids)')->setParameter('ids', $ids), $limit);
    }

    /**
     * @return list<Subject>
     */
    private static function subjects(QueryBuilder $query, int $limit): array
    {
        $rows = $query
            ->select('DISTINCT product.id AS id', 'name.stringValue AS label')
            ->join(ValueRow::class, 'name', 'WITH', 'name.ownerId = product.id AND name.locale = :locale AND name.attribute = (SELECT nameProperty.id FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Attribute nameProperty WHERE nameProperty.code = :name)')
            ->setParameter('name', Attribute::NAME)
            ->orderBy('name.stringValue', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return array_values(array_map(static fn (array $row): Subject => new Subject((string) $row['id'], (string) $row['label']), $rows));
    }

    /**
     * Asks per choice whether anything has it, which stops at the first one; reading them all to find a few brands does not.
     */
    private function choices(QueryBuilder $having): QueryBuilder
    {
        $query = $this->entityManager->createQueryBuilder();

        return $query->select('choice.code AS found')
            ->from(AttributeOption::class, 'choice')
            ->where('choice.attribute = :valueProperty')
            ->andWhere($query->expr()->exists($having->select('value.id')->andWhere('value.option = choice')->getDQL()))
            ->setParameters($having->getParameters());
    }

    private function answered(SubjectSearch $search): QueryBuilder
    {
        $query = $this->shown($search);
        foreach (array_values($search->answers) as $number => $answer) {
            $this->narrow($query, 'answer' . $number, $answer);
        }

        return $query;
    }

    private function narrow(QueryBuilder $query, string $value, FinderAnswer $answer): void
    {
        if ($answer->question->spans) {
            $this->withSpan($query, $value, $answer->question)
                ->andWhere($query->expr()->orX($query->expr()->isNull($value . 'From.id'), $query->expr()->lte($value . 'From.integerValue', ':' . $value)))
                ->andWhere($query->expr()->orX($query->expr()->isNull($value . 'To.id'), $query->expr()->gte($value . 'To.integerValue', ':' . $value)))
                ->setParameter($value, (int) $answer->value);

            return;
        }
        $this->withValue($query, $value, $answer->question);
        match ($answer->question->kept) {
            StorageKind::Option => $query->join($value . '.option', $value . 'Choice', 'WITH', $value . 'Choice.code = :' . $value),
            StorageKind::Boolean => $query->andWhere($query->expr()->eq($value . '.booleanValue', ':' . $value)),
            StorageKind::Integer => $query->andWhere($query->expr()->eq($value . '.integerValue', ':' . $value)),
            default => $query->andWhere($query->expr()->eq($value . '.stringValue', ':' . $value)),
        };
        $query->setParameter($value, match ($answer->question->kept) {
            StorageKind::Boolean => $answer->value === '1',
            StorageKind::Integer => (int) $answer->value,
            default => $answer->value,
        });
    }

    private function withValue(QueryBuilder $query, string $value, FinderQuestion $question): QueryBuilder
    {
        return $query->join(ValueRow::class, $value, 'WITH', $value . '.product = product AND ' . $value . '.attribute = :' . $value . 'Property AND ' . $value . '.locale IN (:locales)')
            ->setParameter('locales', [$query->getParameter('locale')?->getValue(), ValueKey::ALL_LOCALES])
            ->setParameter($value . 'Property', $question->attributeId);
    }

    /**
     * Joins both ends, each of which may be open, of the products that have at least one.
     */
    private function withSpan(QueryBuilder $query, string $value, FinderQuestion $question): QueryBuilder
    {
        foreach (['From', 'To'] as $end) {
            $row = $value . $end;
            $query->leftJoin(ValueRow::class, $row, 'WITH', $row . '.ownerId = product.id AND ' . $row . '.attribute = :' . $value . 'Property AND ' . $row . '.part = :' . $row . 'Part')
                ->setParameter($row . 'Part', lcfirst($end));
        }

        return $query->andWhere($query->expr()->orX($query->expr()->isNotNull($value . 'From.id'), $query->expr()->isNotNull($value . 'To.id')))
            ->setParameter($value . 'Property', $question->attributeId);
    }

    private function shown(SubjectSearch $search): QueryBuilder
    {
        return $this->entityManager->createQueryBuilder()
            ->from(Product::class, 'product')
            ->join(Completeness::class, 'completeness', 'WITH', 'completeness.ownerId = product.id AND completeness.locale = :locale AND completeness.complete = true')
            ->where('product.enabled = true')
            ->andWhere('product.productType IN (:types)')
            ->setParameter('locale', $search->locale)
            ->setParameter('types', $search->productTypeIds);
    }
}

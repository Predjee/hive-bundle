<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Catalog\Application\Fit\FinderQuestion;
use Yiggle\Hive\Catalog\Application\Fit\Subject;
use Yiggle\Hive\Catalog\Application\Fit\SubjectSearch;
use Yiggle\Hive\Catalog\Application\Fit\SubjectsInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Completeness;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ValueKey;
use Yiggle\Hive\Catalog\Domain\Model\ValueRow;

/**
 * Each answer narrows the products by an index of its own, so a hundred thousand of them are no work.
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
        $ids = $this->narrowed($search);
        if ($ids === []) {
            return [];
        }
        $query = $this->withValue($this->shown($search, $ids), $question, $search->locale);
        match ($question->kept) {
            StorageKind::Option => $query->join('value.option', 'choice')->select('DISTINCT choice.code AS found'),
            StorageKind::Boolean => $query->select('DISTINCT value.booleanValue AS found')->andWhere('value.booleanValue IS NOT NULL'),
            default => $query->select('DISTINCT value.stringValue AS found')->andWhere('value.stringValue IS NOT NULL'),
        };

        return array_values(array_map(static fn (array $row): string => \is_bool($row['found']) ? ($row['found'] ? '1' : '0') : (string) $row['found'], $query->getQuery()->getArrayResult()));
    }

    #[\Override]
    public function find(SubjectSearch $search, int $limit): array
    {
        return $this->subjects($search, $this->narrowed($search), $limit);
    }

    #[\Override]
    public function named(SubjectSearch $search, array $ids, int $limit): array
    {
        return $this->subjects($search, $ids, $limit);
    }

    /**
     * @param list<string>|null $ids null for all
     *
     * @return list<Subject>
     */
    private function subjects(SubjectSearch $search, ?array $ids, int $limit): array
    {
        if ($ids === []) {
            return [];
        }
        $rows = $this->shown($search, $ids)
            ->select('product.id AS id', 'name.stringValue AS label')
            ->join(ValueRow::class, 'name', 'WITH', 'name.ownerId = product.id AND name.locale = :locale AND name.attribute = (SELECT nameProperty.id FROM Yiggle\\Hive\\Catalog\\Domain\\Model\\Attribute nameProperty WHERE nameProperty.code = :name)')
            ->setParameter('name', Attribute::NAME)
            ->orderBy('name.stringValue', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return array_values(array_map(static fn (array $row): Subject => new Subject((string) $row['id'], (string) $row['label']), $rows));
    }

    /**
     * @return list<string>|null the ids left after every answer, null when nothing is answered
     */
    private function narrowed(SubjectSearch $search): ?array
    {
        $ids = null;
        foreach ($search->answers as $answer) {
            $query = $this->withValue($this->shown($search, $ids), $answer->question, $search->locale)->select('DISTINCT product.id AS id')->setParameter('answer', $answer->value);
            match ($answer->question->kept) {
                StorageKind::Option => $query->join('value.option', 'choice')->andWhere('choice.code = :answer'),
                StorageKind::Boolean => $query->andWhere('value.booleanValue = :answer')->setParameter('answer', $answer->value === '1'),
                default => $query->andWhere('value.stringValue = :answer'),
            };
            $ids = array_values(array_map(strval(...), $query->getQuery()->getSingleColumnResult()));
            if ($ids === []) {
                return [];
            }
        }

        return $ids;
    }

    private function withValue(QueryBuilder $query, FinderQuestion $question, string $locale): QueryBuilder
    {
        return $query->join(ValueRow::class, 'value', 'WITH', 'value.product = product AND value.attribute = :attribute AND value.locale IN (:locales)')
            ->setParameter('locales', [$locale, ValueKey::ALL_LOCALES])
            ->setParameter('attribute', $question->attributeId);
    }

    /**
     * @param list<string>|null $ids
     */
    private function shown(SubjectSearch $search, ?array $ids): QueryBuilder
    {
        $query = $this->entityManager->createQueryBuilder()
            ->from(Product::class, 'product')
            ->join(Completeness::class, 'completeness', 'WITH', 'completeness.ownerId = product.id AND completeness.locale = :locale AND completeness.complete = true')
            ->where('product.enabled = true')
            ->andWhere('product.productType IN (:types)')
            ->setParameter('locale', $search->locale)
            ->setParameter('types', $search->productTypeIds);

        return $ids === null ? $query : $query->andWhere('product.id IN (:ids)')->setParameter('ids', $ids);
    }
}

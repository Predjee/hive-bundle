<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Infrastructure\Doctrine;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Discount\Application\Admin\DiscountListCriteria;
use Yiggle\Hive\Discount\Application\Admin\DiscountListQueryInterface;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountCodeSeries;
use Yiggle\Hive\Discount\Domain\Model\DiscountCodeUses;
use Yiggle\Hive\Discount\Domain\Model\DiscountStanding;
use Yiggle\Hive\Discount\Domain\Repository\DiscountCodeRepositoryInterface;

/**
 * Pages over two tables without a UNION, which DQL lacks: reads only the keys of both with what decides where they
 * stand, merges them and loads one page. The generated codes of a series are only counted here.
 *
 * @phpstan-type Key array{uuid: string, createdAt: \DateTimeImmutable, class: class-string<DiscountCode>|class-string<DiscountCodeSeries>, standing: DiscountStanding}
 *
 * @internal
 */
final readonly class DiscountListQuery implements DiscountListQueryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private DiscountCodeRepositoryInterface $codes,
    ) {
    }

    #[\Override]
    public function findPage(int $page, int $limit, DiscountListCriteria $criteria): array
    {
        $keys = [
            ...$this->codeKeys($criteria),
            ...$this->seriesKeys($criteria),
        ];
        $standings = array_count_values(array_map(static fn (array $key): string => $key['standing']->value, $keys));
        if ($criteria->standing !== null) {
            $keys = array_values(array_filter($keys, static fn (array $key): bool => $key['standing'] === $criteria->standing));
        }
        usort($keys, static fn (array $a, array $b): int => [$b['createdAt'], $b['uuid']] <=> [$a['createdAt'], $a['uuid']]);
        $pageKeys = \array_slice($keys, ($page - 1) * $limit, $limit);

        $loaded = $this->load($pageKeys);
        $items = array_values(array_filter(array_map(static fn (array $key): DiscountCode|DiscountCodeSeries|null => $loaded[$key['uuid']] ?? null, $pageKeys)));

        return [
            'items' => $items,
            'total' => \count($keys),
            'standings' => $standings,
        ];
    }

    #[\Override]
    public function find(string $uuid): DiscountCode|DiscountCodeSeries|null
    {
        $code = $this->entityManager->find(DiscountCode::class, $uuid);
        if ($code instanceof DiscountCode) {
            return $code->getSeries() === null ? $code : null;
        }

        return $this->entityManager->find(DiscountCodeSeries::class, $uuid);
    }

    /**
     * @param list<string> $deniedForms
     */
    private function codes(?string $search, array $deniedForms): QueryBuilder
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->from(DiscountCode::class, 'd')
            ->where('d.series IS NULL');
        if ($search !== null) {
            $qb->andWhere('d.code LIKE :code')->setParameter('code', self::like(DiscountCode::normalize($search)));
        }
        DeniedForms::exclude($qb, DiscountCode::class, 'd', $deniedForms);

        return $qb;
    }

    /**
     * @param list<string> $deniedForms
     */
    private function series(?string $search, array $deniedForms): QueryBuilder
    {
        $qb = $this->entityManager->createQueryBuilder()->from(DiscountCodeSeries::class, 's');
        if ($search !== null) {
            $qb->andWhere('LOWER(s.name) LIKE :name OR EXISTS (SELECT c.uuid FROM ' . DiscountCode::class . ' c WHERE c.series = s AND c.code LIKE :code)')
                ->setParameter('name', self::like(mb_strtolower($search)))
                ->setParameter('code', self::like(DiscountCode::normalize($search)));
        }
        DeniedForms::exclude($qb, DiscountCodeSeries::class, 's', $deniedForms);

        return $qb;
    }

    /**
     * @return list<Key>
     */
    private function codeKeys(DiscountListCriteria $criteria): array
    {
        /** @var list<array{uuid: string, createdAt: \DateTimeImmutable, active: bool, validFrom: ?\DateTimeImmutable, validUntil: ?\DateTimeImmutable, maxUses: ?int, uses: int}> $rows */
        $rows = $this->codes($criteria->search, $criteria->deniedForms)
            ->select('d.uuid AS uuid', 'd.createdAt AS createdAt', 'd.active AS active', 'd.validFrom AS validFrom', 'd.validUntil AS validUntil', 'd.usage.maxUses AS maxUses', 'd.usage.uses AS uses')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'uuid' => $row['uuid'],
            'createdAt' => $row['createdAt'],
            'class' => DiscountCode::class,
            'standing' => DiscountStanding::of($row['active'], $row['validFrom'], $row['validUntil'], DiscountCodeUses::leftOf($row['maxUses'], $row['uses']), $criteria->now),
        ], $rows);
    }

    /**
     * A series has a use left while one of its codes is unused.
     *
     * @return list<Key>
     */
    private function seriesKeys(DiscountListCriteria $criteria): array
    {
        /** @var list<array{uuid: string, createdAt: \DateTimeImmutable, active: bool, validFrom: ?\DateTimeImmutable, validUntil: ?\DateTimeImmutable}> $rows */
        $rows = $this->series($criteria->search, $criteria->deniedForms)
            ->select('s.uuid AS uuid', 's.createdAt AS createdAt', 's.active AS active', 's.validFrom AS validFrom', 's.validUntil AS validUntil')
            ->getQuery()
            ->getArrayResult();
        $usage = $rows === [] ? [] : $this->codes->usageBySeries(array_column($rows, 'uuid'));

        return array_map(static fn (array $row): array => [
            'uuid' => $row['uuid'],
            'createdAt' => $row['createdAt'],
            'class' => DiscountCodeSeries::class,
            'standing' => DiscountStanding::of(
                $row['active'],
                $row['validFrom'],
                $row['validUntil'],
                ($usage[$row['uuid']]['used'] ?? 0) < ($usage[$row['uuid']]['total'] ?? 0),
                $criteria->now,
            ),
        ], $rows);
    }

    /**
     * One query per kind of entry on the page.
     *
     * @param list<array{uuid: string, class: class-string<DiscountCode>|class-string<DiscountCodeSeries>}> $keys
     * @return array<string, DiscountCode|DiscountCodeSeries> by uuid
     */
    private function load(array $keys): array
    {
        $loaded = [];
        foreach ([DiscountCode::class, DiscountCodeSeries::class] as $class) {
            $uuids = array_values(array_map(
                static fn (array $key): string => $key['uuid'],
                array_filter($keys, static fn (array $key): bool => $key['class'] === $class),
            ));
            foreach ($uuids === [] ? [] : $this->withForms($class, $uuids) as $entity) {
                $loaded[$entity->getUuid()] = $entity;
            }
        }

        return $loaded;
    }

    /**
     * @param class-string<DiscountCode>|class-string<DiscountCodeSeries> $class
     * @param list<string> $uuids
     * @return list<DiscountCode|DiscountCodeSeries>
     */
    private function withForms(string $class, array $uuids): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('d', 'form')
            ->from($class, 'd')
            ->leftJoin('d.forms', 'form')
            ->where('d.uuid IN (:uuids)')
            ->setParameter('uuids', $uuids, ArrayParameterType::STRING)
            ->getQuery()
            ->getResult();
    }

    private static function like(string $value): string
    {
        return '%' . addcslashes($value, '%_\\') . '%';
    }
}

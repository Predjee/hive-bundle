<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Repository\DiscountCodeRepositoryInterface;

/**
 * @internal
 *
 * @extends ServiceEntityRepository<DiscountCode>
 */
final class DiscountCodeRepository extends ServiceEntityRepository implements DiscountCodeRepositoryInterface
{
    private const int LOOKUP_CHUNK = 500;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DiscountCode::class);
    }

    #[\Override]
    public function add(DiscountCode $code): void
    {
        $this->getEntityManager()->persist($code);
    }

    #[\Override]
    public function remove(DiscountCode $code): void
    {
        $this->getEntityManager()->remove($code);
    }

    #[\Override]
    public function findByUuid(string $uuid): ?DiscountCode
    {
        return $this->find($uuid);
    }

    #[\Override]
    public function findByCode(string $code): ?DiscountCode
    {
        $code = DiscountCode::normalize($code);

        return $code === '' ? null : $this->findOneBy([
            'code' => $code,
        ]);
    }

    #[\Override]
    public function existingCodes(array $codes): array
    {
        $existing = [];
        foreach (array_chunk($codes, self::LOOKUP_CHUNK) as $chunk) {
            $found = $this->createQueryBuilder('d')
                ->select('d.code')
                ->where('d.code IN (:codes)')
                ->setParameter('codes', $chunk, ArrayParameterType::STRING)
                ->getQuery()
                ->getSingleColumnResult();
            array_push($existing, ...$found);
        }

        return $existing;
    }

    // One UPDATE with the limit in its WHERE clause, so two payments at the same moment cannot both take the last use.
    #[\Override]
    public function recordUse(string $code, string $submissionUuid): bool
    {
        $updated = $this->getEntityManager()->createQueryBuilder()
            ->update(DiscountCode::class, 'd')
            ->set('d.usage.uses', 'd.usage.uses + 1')
            ->set('d.usage.usedBy', ':submission')
            ->set('d.usage.heldBy', 'NULL')
            ->set('d.usage.heldUntil', 'NULL')
            ->where('d.code = :code')
            ->andWhere('d.usage.maxUses IS NULL OR d.usage.uses < d.usage.maxUses')
            ->setParameter('code', DiscountCode::normalize($code))
            ->setParameter('submission', $submissionUuid)
            ->getQuery()
            ->execute();

        return $updated === 1;
    }

    #[\Override]
    public function returnUse(string $code, string $submissionUuid): void
    {
        $this->getEntityManager()->createQueryBuilder()
            ->update(DiscountCode::class, 'd')
            ->set('d.usage.uses', 'd.usage.uses - 1')
            ->set('d.usage.usedBy', 'NULL')
            ->where('d.code = :code')
            ->andWhere('d.usage.uses > 0')
            ->andWhere('d.usage.maxUses IS NULL OR d.usage.maxUses > 1 OR d.usage.usedBy = :submission')
            ->setParameter('code', DiscountCode::normalize($code))
            ->setParameter('submission', $submissionUuid)
            ->getQuery()
            ->execute();
    }

    // One UPDATE that only matches a free code, so two visitors paying at the same moment cannot both hold it.
    #[\Override]
    public function hold(string $code, string $holder, \DateTimeImmutable $until, \DateTimeImmutable $now): bool
    {
        $updated = $this->getEntityManager()->createQueryBuilder()
            ->update(DiscountCode::class, 'd')
            ->set('d.usage.heldBy', ':holder')
            ->set('d.usage.heldUntil', ':until')
            ->where('d.code = :code')
            ->andWhere('d.usage.maxUses IS NULL OR d.usage.uses < d.usage.maxUses')
            ->andWhere('d.usage.heldBy IS NULL OR d.usage.heldBy = :holder OR d.usage.heldUntil < :now')
            ->setParameter('code', DiscountCode::normalize($code))
            ->setParameter('holder', $holder)
            ->setParameter('until', $until, Types::DATETIME_IMMUTABLE)
            ->setParameter('now', $now, Types::DATETIME_IMMUTABLE)
            ->getQuery()
            ->execute();

        return $updated === 1;
    }

    #[\Override]
    public function release(string $code, string $holder): void
    {
        $this->getEntityManager()->createQueryBuilder()
            ->update(DiscountCode::class, 'd')
            ->set('d.usage.heldBy', 'NULL')
            ->set('d.usage.heldUntil', 'NULL')
            ->where('d.code = :code')
            ->andWhere('d.usage.heldBy = :holder')
            ->setParameter('code', DiscountCode::normalize($code))
            ->setParameter('holder', $holder)
            ->getQuery()
            ->execute();
    }

    #[\Override]
    public function findPage(int $page, int $limit, ?string $search, ?string $seriesUuid = null, array $deniedForms = []): array
    {
        $qb = $this->createQueryBuilder('d');
        if ($seriesUuid === null) {
            $qb->andWhere('d.series IS NULL');
        } else {
            $qb->andWhere('IDENTITY(d.series) = :series')->setParameter('series', $seriesUuid);
        }
        if ($search !== null && $search !== '') {
            $qb->andWhere('d.code LIKE :search')->setParameter('search', '%' . addcslashes(DiscountCode::normalize($search), '%_\\') . '%');
        }
        DeniedForms::exclude($qb, DiscountCode::class, 'd', $deniedForms);

        $total = (int) (clone $qb)->select('COUNT(d.uuid)')->getQuery()->getSingleScalarResult();

        $items = $qb->orderBy('d.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return [
            'items' => $items,
            'total' => $total,
        ];
    }

    #[\Override]
    public function usageBySeries(array $seriesUuids): array
    {
        if ($seriesUuids === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('d')
            ->select('IDENTITY(d.series) AS series', 'COUNT(d.uuid) AS total', 'SUM(CASE WHEN d.usage.uses > 0 THEN 1 ELSE 0 END) AS used')
            ->where('IDENTITY(d.series) IN (:series)')
            ->setParameter('series', $seriesUuids, ArrayParameterType::STRING)
            ->groupBy('d.series')
            ->getQuery()
            ->getArrayResult();

        $usage = [];
        foreach ($rows as $row) {
            $usage[$row['series']] = [
                'total' => (int) $row['total'],
                'used' => (int) $row['used'],
            ];
        }

        return $usage;
    }

    #[\Override]
    public function iterateSeries(string $seriesUuid): iterable
    {
        return $this->createQueryBuilder('d')
            ->where('IDENTITY(d.series) = :series')
            ->setParameter('series', $seriesUuid)
            ->orderBy('d.createdAt', 'ASC')
            ->addOrderBy('d.code', 'ASC')
            ->getQuery()
            ->toIterable();
    }

    #[\Override]
    public function removeSeriesCodes(string $seriesUuid): void
    {
        $this->getEntityManager()->createQueryBuilder()
            ->delete(DiscountCode::class, 'd')
            ->where('IDENTITY(d.series) = :series')
            ->setParameter('series', $seriesUuid)
            ->getQuery()
            ->execute();
    }
}

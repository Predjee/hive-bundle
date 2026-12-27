<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\Model\ReturnLabel;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\ReturnNotFound;
use Yiggle\Hive\Returns\Domain\ReturnState;
use Yiggle\Hive\Shared\Infrastructure\Doctrine\RowLock;

/**
 * @extends ServiceEntityRepository<CustomerReturn>
 *
 * @internal
 */
final class DoctrineReturnRepository extends ServiceEntityRepository implements ReturnRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CustomerReturn::class);
    }

    #[\Override]
    public function get(string $id): CustomerReturn
    {
        return $this->find($id) ?? throw ReturnNotFound::withId($id);
    }

    #[\Override]
    public function ofSubmission(string $submissionUuid): array
    {
        return array_values($this->findBy([
            'submissionUuid' => $submissionUuid,
        ], [
            'id' => 'ASC',
        ]));
    }

    #[\Override]
    public function latest(int $limit): array
    {
        /** @var list<CustomerReturn> */
        return $this->createQueryBuilder('r')
            ->addSelect('o', 'submission')
            ->addSelect('CASE WHEN r.state = :received THEN 0 WHEN r.state = :announced THEN 1 ELSE 2 END AS HIDDEN turn')
            ->join('r.order', 'o')
            ->join('o.submission', 'submission')
            ->setParameter('received', ReturnState::Received->value)
            ->setParameter('announced', ReturnState::Announced->value)
            ->orderBy('turn')
            ->addOrderBy('r.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    #[\Override]
    public function save(CustomerReturn $return): void
    {
        $this->getEntityManager()->persist($return);
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function labelOf(CustomerReturn $return): ?ReturnLabel
    {
        return $this->getEntityManager()->getRepository(ReturnLabel::class)->findOneBy([
            'return' => $return,
        ]);
    }

    #[\Override]
    public function keepLabel(ReturnLabel $label): void
    {
        $this->getEntityManager()->persist($label);
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function removeLabel(ReturnLabel $label): void
    {
        $this->getEntityManager()->remove($label);
        $this->getEntityManager()->flush();
    }

    #[\Override]
    public function change(CustomerReturn $return, \Closure $change): void
    {
        RowLock::change($this->getEntityManager(), $return, static function () use ($change): void {
            $change();
        });
    }
}

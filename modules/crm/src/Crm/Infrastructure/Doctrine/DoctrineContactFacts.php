<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;
use Yiggle\Hive\Crm\Application\Groups\ContactFactsInterface;
use Yiggle\Hive\Crm\Domain\Model\ContactLink;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ordering\Domain\Model\RefundStatus;

/**
 * @internal
 */
final readonly class DoctrineContactFacts implements ContactFactsInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function everybody(?array $among): array
    {
        return self::ids($this->links($among));
    }

    #[\Override]
    public function whoSent(array $formUuids, ?array $among): array
    {
        return self::ids($this->links($among)
            ->andWhere('submission.form IN (:forms)')
            ->setParameter('forms', $formUuids));
    }

    #[\Override]
    public function whoWasHereSince(\DateTimeImmutable $since, ?array $among): array
    {
        return self::ids($this->links($among)
            ->andWhere('submission.createdAt >= :since')
            ->setParameter('since', $since));
    }

    #[\Override]
    public function whatWasBought(?\DateTimeImmutable $since, ?array $itemReferences, ?array $among): array
    {
        $paid = self::amounts($this->purchases($since, $itemReferences, $among)->select('link.contactId AS contact', 'purchase.currency AS currency', 'SUM(purchase.totalMinor) AS minor'));
        $back = self::amounts($this->purchases($since, $itemReferences, $among)->select('link.contactId AS contact', 'purchase.currency AS currency', 'SUM(refund.amountMinor) AS minor')
            ->innerJoin(RefundInterface::class, 'refund', Join::WITH, 'refund.order = purchase AND refund.status = :back')
            ->setParameter('back', RefundStatus::Refunded));
        $perContact = [];
        foreach ($back as $row) {
            $perContact[$row['contact']][$row['currency']] = $row['minor'];
        }

        return array_map(static fn (array $row): array => [
            ...$row,
            'minor' => $row['minor'] - ($perContact[$row['contact']][$row['currency']] ?? 0),
        ], $paid);
    }

    /**
     * @param list<string>|null $itemReferences
     * @param list<string>|null $among
     */
    private function purchases(?\DateTimeImmutable $since, ?array $itemReferences, ?array $among): QueryBuilder
    {
        $query = $this->links($among)
            ->innerJoin(OrderInterface::class, 'purchase', Join::WITH, 'purchase.submission = submission')
            ->andWhere('purchase.lifecycle.state IN (:bought)')
            ->setParameter('bought', [OrderState::Paid, OrderState::PartiallyRefunded])
            ->groupBy('link.contactId', 'purchase.currency');
        if ($since !== null) {
            $query->andWhere('purchase.placedAt >= :since')->setParameter('since', $since);
        }
        if ($itemReferences !== null) {
            $query->andWhere('EXISTS (SELECT 1 FROM ' . OrderLineInterface::class . ' line WHERE line.order = purchase AND line.origin.itemReference IN (:items))')
                ->setParameter('items', $itemReferences);
        }

        return $query;
    }

    /**
     * @return list<array{contact: string, currency: string, minor: int}>
     */
    private static function amounts(QueryBuilder $query): array
    {
        /** @var list<array{contact: string, currency: string, minor: int|string}> $rows */
        $rows = $query->getQuery()->getArrayResult();

        return array_map(static fn (array $row): array => [
            ...$row,
            'minor' => (int) $row['minor'],
        ], $rows);
    }

    /**
     * @param list<string>|null $among
     */
    private function links(?array $among): QueryBuilder
    {
        $query = $this->em->createQueryBuilder()
            ->select('DISTINCT link.contactId')
            ->from(ContactLink::class, 'link')
            ->innerJoin('link.submission', 'submission');

        return $among === null ? $query : $query->andWhere('link.contactId IN (:among)')->setParameter('among', $among);
    }

    /**
     * @return list<string>
     */
    private static function ids(QueryBuilder $query): array
    {
        return array_column($query->getQuery()->getArrayResult(), 'contactId');
    }
}

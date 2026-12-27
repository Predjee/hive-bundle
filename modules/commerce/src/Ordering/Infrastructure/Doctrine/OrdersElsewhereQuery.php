<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Doctrine;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Ordering\Application\Connection\OrdersElsewhereInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderHandover;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;

/**
 * @internal
 */
final readonly class OrdersElsewhereQuery implements OrdersElsewhereInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function orderIdOf(string $system, string $reference): ?string
    {
        $found = $this->em->createQueryBuilder()
            ->select('IDENTITY(h.order) AS id')
            ->from(OrderHandover::class, 'h')
            ->andWhere('h.system = :system')
            ->andWhere('h.reference = :reference')
            ->setParameter('system', $system)
            ->setParameter('reference', $reference)
            ->setMaxResults(1)
            ->getQuery()
            ->getArrayResult();

        return $found[0]['id'] ?? null;
    }

    #[\Override]
    public function stuckOrderIds(): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('DISTINCT IDENTITY(h.order) AS id')
            ->from(OrderHandover::class, 'h')
            ->andWhere('h.problem IS NOT NULL OR h.attempts >= :limit')
            ->setParameter('limit', OrderHandover::STUCK_AFTER)
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'id');
    }

    #[\Override]
    public function unitsUnknownTo(string $system, array $articleNumbers, \DateTimeImmutable $at): array
    {
        if ($articleNumbers === []) {
            return [];
        }
        $rows = $this->em->createQueryBuilder()
            ->select('line.text.articleNumber AS article', 'SUM(line.amounts.quantity) AS units')
            ->from(OrderHandover::class, 'h')
            ->join('h.order', 'o')
            ->join('o.lines', 'line')
            ->andWhere('h.system = :system')
            ->andWhere('h.knownSince IS NULL OR h.knownSince > :at')
            ->andWhere('line.text.articleNumber IN (:articles)')
            ->andWhere('o.lifecycle.state NOT IN (:ended)')
            // An unpaid online order only holds its units.
            ->andWhere('o.lifecycle.state <> :placed OR o.paymentMethod = :offline OR o.totalMinor = 0')
            ->setParameter('system', $system)
            ->setParameter('at', $at, Types::DATETIME_IMMUTABLE)
            ->setParameter('articles', $articleNumbers)
            ->setParameter('ended', [OrderState::Cancelled->value, OrderState::Refunded->value])
            ->setParameter('placed', OrderState::Placed->value)
            ->setParameter('offline', OrderPaymentMethod::Offline->value)
            ->groupBy('line.text.articleNumber')
            ->getQuery()
            ->getArrayResult();

        return array_map(\intval(...), array_column($rows, 'units', 'article'));
    }
}

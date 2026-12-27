<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shop\Application\Order\BoughtTogetherInterface;
use Yiggle\Hive\Shop\Application\Order\SoldItemsInterface;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;

/**
 * Counted in the paid orders of the last year. Two products need a few orders in common before it is said, so one customer's list never shows.
 *
 * @internal
 */
final readonly class DoctrineBoughtTogether implements BoughtTogetherInterface
{
    private const string SINCE = '-1 year';

    /**
     * Enough to add the variants of a product up.
     */
    private const int READ = 200;

    public function __construct(
        private EntityManagerInterface $em,
        private SoldItemsInterface $sold,
        private ProductDirectoryInterface $products,
        private ClockInterface $clock,
        #[Autowire(param: 'yiggle_hive.shop.bought_together')]
        private int $least,
    ) {
    }

    #[\Override]
    public function with(array $productIds, int $limit): array
    {
        $references = $this->least === 0 || $productIds === [] ? [] : $this->sold->referencesOf($productIds);
        if ($references === []) {
            return [];
        }
        $times = [];
        foreach ($this->inTheSameOrder($references) as ['item' => $item, 'times' => $orders]) {
            $itemId = ShopAvailability::itemId(new ItemReference($item));
            $productId = $itemId === null ? null : $this->products->productIdOf($itemId);
            if ($productId !== null) {
                $times[$productId] = ($times[$productId] ?? 0) + (int) $orders;
            }
        }
        $often = array_filter($times, fn (int $orders): bool => $orders >= $this->least);
        arsort($often);

        return array_map(strval(...), \array_slice(array_keys($often), 0, $limit));
    }

    /**
     * @param list<string> $references
     *
     * @return list<array{item: string, times: int|string}>
     */
    private function inTheSameOrder(array $references): array
    {
        /** @var list<array{item: string, times: int|string}> $rows */
        $rows = $this->em->createQueryBuilder()
            ->select('other.origin.itemReference AS item', 'COUNT(DISTINCT purchase.id) AS times')
            ->from(OrderLineInterface::class, 'line')
            ->innerJoin(OrderInterface::class, 'purchase', 'WITH', 'line.order = purchase')
            ->innerJoin(OrderLineInterface::class, 'other', 'WITH', 'other.order = purchase')
            ->andWhere('line.origin.itemReference IN (:items)')
            ->andWhere('other.origin.itemReference LIKE :shop')
            ->andWhere('other.origin.itemReference NOT IN (:items)')
            ->andWhere('purchase.lifecycle.state IN (:bought)')
            ->andWhere('purchase.placedAt >= :since')
            ->groupBy('other.origin.itemReference')
            ->orderBy('times', 'DESC')
            ->setParameter('items', $references)
            ->setParameter('shop', ShopAvailability::reference('%')->value)
            ->setParameter('bought', [OrderState::Paid, OrderState::PartiallyRefunded])
            ->setParameter('since', $this->clock->now()->modify(self::SINCE))
            ->setMaxResults(self::READ)
            ->getQuery()
            ->getArrayResult();

        return $rows;
    }
}

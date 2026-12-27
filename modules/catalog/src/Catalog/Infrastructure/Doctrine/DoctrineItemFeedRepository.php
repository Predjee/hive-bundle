<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Catalog\Domain\Model\ItemFeed;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ItemFeedRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineItemFeedRepository implements ItemFeedRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function sourceOf(string $itemId, string $field): ?string
    {
        // Not find(): that gives a feed released in this request.
        $rows = $this->em->createQueryBuilder()
            ->select('feed.source')
            ->from(ItemFeed::class, 'feed')
            ->andWhere('feed.itemId = :item')
            ->andWhere('feed.field = :field')
            ->setParameter('item', $itemId)
            ->setParameter('field', $field)
            ->getQuery()
            ->getArrayResult();

        return $rows[0]['source'] ?? null;
    }

    #[\Override]
    public function ofProduct(string $productId): array
    {
        $rows = $this->em->createQueryBuilder()
            ->select('DISTINCT feed.field', 'feed.source')
            ->from(ItemFeed::class, 'feed')
            ->andWhere('feed.product = :product')
            ->setParameter('product', $productId)
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'source', 'field');
    }

    #[\Override]
    public function keep(array $items, string $field, string $source): void
    {
        /** @var list<ItemFeed> $known */
        $known = $this->em->createQueryBuilder()
            ->select('feed')
            ->from(ItemFeed::class, 'feed')
            ->andWhere('feed.field = :field')
            ->andWhere('feed.itemId IN (:items)')
            ->setParameter('field', $field)
            ->setParameter('items', array_keys($items))
            ->getQuery()
            ->getResult();
        foreach ($known as $feed) {
            $feed->follow($source);
            unset($items[$feed->getItemId()]);
        }
        foreach ($items as $itemId => $productId) {
            $product = $this->em->getReference(Product::class, $productId);
            if ($product !== null) {
                $this->em->persist(new ItemFeed((string) $itemId, $field, $product, $source));
            }
        }
    }

    #[\Override]
    public function release(string $source, string $field): int
    {
        return (int) $this->em->createQueryBuilder()
            ->delete(ItemFeed::class, 'feed')
            ->andWhere('feed.source = :source')
            ->andWhere('feed.field = :field')
            ->setParameter('source', $source)
            ->setParameter('field', $field)
            ->getQuery()
            ->execute();
    }
}

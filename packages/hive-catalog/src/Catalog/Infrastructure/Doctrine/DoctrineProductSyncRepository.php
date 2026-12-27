<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductSync;
use Yiggle\Hive\Catalog\Domain\Repository\ProductSyncRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineProductSyncRepository implements ProductSyncRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    #[\Override]
    public function of(Product $product): ?ProductSync
    {
        return $this->em->getUnitOfWork()->isScheduledForInsert($product) ? null : $this->em->getRepository(ProductSync::class)->findOneBy([
            'product' => $product,
        ]);
    }

    #[\Override]
    public function add(ProductSync $sync): void
    {
        $this->em->persist($sync);
    }

    #[\Override]
    public function unseenSince(string $source, \DateTimeImmutable $since): array
    {
        /** @var list<string> */
        return $this->em->createQueryBuilder()
            ->select('product.id')
            ->from(ProductSync::class, 'sync')
            ->join('sync.product', 'product')
            ->where('product.origin.source = :source')
            ->andWhere('product.origin.gone = false')
            ->andWhere('sync.seenAt < :since')
            ->setParameter('source', $source)
            ->setParameter('since', $since, Types::DATETIME_IMMUTABLE)
            ->getQuery()
            ->getSingleColumnResult();
    }

    #[\Override]
    public function productsOf(string $source): array
    {
        /** @var list<string> */
        return $this->em->createQueryBuilder()
            ->select('product.id')
            ->from(Product::class, 'product')
            ->where('product.origin.source = :source')
            ->setParameter('source', $source)
            ->getQuery()
            ->getSingleColumnResult();
    }

    #[\Override]
    public function forget(string $source): void
    {
        $this->em->createQuery('DELETE FROM ' . ProductSync::class . ' sync WHERE sync.product IN (SELECT product.id FROM ' . Product::class . ' product WHERE product.origin.source = :source)')
            ->execute([
                'source' => $source,
            ]);
    }
}

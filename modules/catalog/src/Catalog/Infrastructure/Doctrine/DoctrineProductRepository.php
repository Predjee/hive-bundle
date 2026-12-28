<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\SkuClaim;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * @extends ServiceEntityRepository<Product>
 *
 * @internal
 */
final class DoctrineProductRepository extends ServiceEntityRepository implements ProductRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * Variants and values in one query each, so a product with many variants loads in a fixed number of queries. A
     * product added in this transaction and not yet flushed is found as well.
     */
    #[\Override]
    public function get(string $id): ?Product
    {
        $added = $this->getEntityManager()->getUnitOfWork()->tryGetById($id, Product::class);
        if ($added instanceof Product && $this->getEntityManager()->getUnitOfWork()->isScheduledForInsert($added)) {
            return $added;
        }
        $product = $this->createQueryBuilder('product')
            ->leftJoin('product.variants', 'variant')
            ->addSelect('variant')
            ->where('product.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
        if (! $product instanceof Product) {
            return null;
        }
        $this->getEntityManager()->createQueryBuilder()
            ->select('product', 'row')
            ->from(Product::class, 'product')
            ->leftJoin('product.values', 'row')
            ->where('product.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getResult();

        return $product;
    }

    #[\Override]
    public function ofIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        /** @var list<Product> $found */
        $found = $this->createQueryBuilder('product')
            ->leftJoin('product.variants', 'variant')
            ->addSelect('variant')
            ->where('product.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
        $this->getEntityManager()->createQueryBuilder()
            ->select('product', 'row')
            ->from(Product::class, 'product')
            ->leftJoin('product.values', 'row')
            ->where('product.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
        $byId = [];
        foreach ($found as $product) {
            $byId[$product->getId()] = $product;
        }

        return array_values(array_filter(array_map(static fn (string $id): ?Product => $byId[$id] ?? null, $ids)));
    }

    #[\Override]
    public function add(Product $product): void
    {
        $this->getEntityManager()->persist($product);
    }

    #[\Override]
    public function idsOfType(string $productTypeId): array
    {
        /** @var list<string> */
        return $this->createQueryBuilder('product')
            ->select('product.id')
            ->where('product.productType = :type')
            ->setParameter('type', $productTypeId)
            ->getQuery()
            ->getSingleColumnResult();
    }

    #[\Override]
    public function ids(): array
    {
        /** @var list<string> */
        return $this->createQueryBuilder('product')->select('product.id')->getQuery()->getSingleColumnResult();
    }

    #[\Override]
    public function forget(): void
    {
        $this->getEntityManager()->clear();
    }

    #[\Override]
    public function saveAndForget(): void
    {
        $this->getEntityManager()->flush();
        $this->getEntityManager()->clear();
    }

    #[\Override]
    public function remove(Product $product): void
    {
        $this->getEntityManager()->remove($product);
    }

    #[\Override]
    public function skuOwner(string $sku): ?string
    {
        return $this->getEntityManager()->find(SkuClaim::class, $sku)?->getOwnerId();
    }

    #[\Override]
    public function skusOf(array $ownerIds): array
    {
        /** @var list<array{ownerId: string, sku: string}> $rows */
        $rows = $this->getEntityManager()->createQueryBuilder()
            ->select('claim.ownerId', 'claim.sku')
            ->from(SkuClaim::class, 'claim')
            ->where('claim.ownerId IN (:owners)')
            ->setParameter('owners', $ownerIds)
            ->getQuery()
            ->getArrayResult();

        return array_column($rows, 'sku', 'ownerId');
    }

    #[\Override]
    public function itemsBySku(array $skus): array
    {
        /** @var list<array{ownerId: string, sku: string, productId: string|null}> $rows */
        $rows = $this->getEntityManager()->createQueryBuilder()
            ->select('claim.ownerId', 'claim.sku', 'IDENTITY(variant.product) AS productId')
            ->from(SkuClaim::class, 'claim')
            ->leftJoin(Variant::class, 'variant', Join::WITH, 'variant.id = claim.ownerId')
            ->andWhere('claim.sku IN (:skus)')
            ->setParameter('skus', $skus)
            ->getQuery()
            ->getArrayResult();
        $items = [];
        foreach ($rows as $row) {
            $items[mb_strtolower($row['sku'])] = [
                'itemId' => $row['ownerId'],
                'productId' => $row['productId'] ?? $row['ownerId'],
            ];
        }

        return $items;
    }

    #[\Override]
    public function byExternalId(string $externalId): ?Product
    {
        return $this->findOneBy([
            'externalId' => $externalId,
        ]);
    }

    #[\Override]
    public function ofVariant(string $variantIdOrExternalId): ?Product
    {
        /** @var Product|null */
        return $this->createQueryBuilder('product')
            ->join('product.variants', 'variant')
            ->where('variant.id = :key OR variant.externalId = :key')
            ->setParameter('key', $variantIdOrExternalId)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    #[\Override]
    public function ownersOf(array $itemIds): array
    {
        /** @var list<string> $products */
        $products = $this->createQueryBuilder('product')
            ->select('product.id')
            ->where('product.id IN (:items)')
            ->setParameter('items', $itemIds)
            ->getQuery()
            ->getSingleColumnResult();
        /** @var list<array{owner: string, id: string, externalId: ?string}> $variants */
        $variants = $this->createQueryBuilder('product')
            ->select('product.id AS owner', 'variant.id', 'variant.externalId')
            ->join('product.variants', 'variant')
            ->where('variant.id IN (:items) OR variant.externalId IN (:items)')
            ->setParameter('items', $itemIds)
            ->getQuery()
            ->getArrayResult();
        $fromElsewhere = array_filter($variants, static fn (array $variant): bool => $variant['externalId'] !== null);
        $owners = array_combine($products, $products) + array_column($variants, 'owner', 'id') + array_column($fromElsewhere, 'owner', 'externalId');

        return array_intersect_key($owners, array_flip($itemIds));
    }
}

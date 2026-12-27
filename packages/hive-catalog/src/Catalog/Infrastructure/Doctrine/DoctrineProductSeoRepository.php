<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductSeo;
use Yiggle\Hive\Catalog\Domain\Repository\ProductSeoRepositoryInterface;

/**
 * @extends ServiceEntityRepository<ProductSeo>
 *
 * @internal
 */
final class DoctrineProductSeoRepository extends ServiceEntityRepository implements ProductSeoRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProductSeo::class);
    }

    #[\Override]
    public function get(Product $product, string $locale): ?ProductSeo
    {
        return $this->ofProduct($product)[$locale] ?? null;
    }

    /**
     * Rows added in this request and not flushed yet count too, so a save that writes several languages finds them.
     */
    #[\Override]
    public function ofProduct(Product $product): array
    {
        $rows = [];
        $stored = $this->getEntityManager()->getUnitOfWork()->isScheduledForInsert($product) ? [] : $this->findBy([
            'product' => $product,
        ]);
        foreach ([...$stored, ...$this->pending($product)] as $row) {
            $rows[$row->getLocale()] = $row;
        }

        return $rows;
    }

    #[\Override]
    public function inLocale(array $products, string $locale): array
    {
        $rows = [];
        foreach ($this->findBy([
            'product' => $products,
            'locale' => $locale,
        ]) as $row) {
            $rows[$row->getProduct()->getId()] = $row;
        }

        return $rows;
    }

    #[\Override]
    public function add(ProductSeo $seo): void
    {
        $this->getEntityManager()->persist($seo);
    }

    #[\Override]
    public function outOfSitemap(string $locale): array
    {
        return array_values(array_map(strval(...), $this->getEntityManager()->getConnection()->fetchFirstColumn('SELECT product_id FROM hive_catalog_product_seo WHERE locale = ? AND (no_index = 1 OR hide_in_sitemap = 1)', [$locale])));
    }

    /**
     * @return list<ProductSeo>
     */
    private function pending(Product $product): array
    {
        return array_values(array_filter($this->getEntityManager()->getUnitOfWork()->getScheduledEntityInsertions(), static fn (object $entity): bool => $entity instanceof ProductSeo && $entity->getProduct() === $product));
    }
}

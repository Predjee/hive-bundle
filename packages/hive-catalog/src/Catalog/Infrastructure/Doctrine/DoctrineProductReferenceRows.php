<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Catalog\Domain\Model\ValueRow;

/**
 * What a product's values point to: media, pages and other products, with the property and locale they are in.
 *
 * @internal
 */
final readonly class DoctrineProductReferenceRows
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return list<array{kind: string, id: string, property: string, locale: string}>
     */
    public function of(string $productId): array
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select('DISTINCT row.referenceKind AS kind', 'row.referenceId AS id', 'attribute.code AS property', 'row.locale AS locale')
            ->from(ValueRow::class, 'row')
            ->join('row.attribute', 'attribute')
            ->where('row.product = :product')
            ->andWhere('row.referenceId IS NOT NULL')
            ->setParameter('product', $productId)
            ->getQuery()
            ->getArrayResult();

        return array_values(array_map(static fn (array $row): array => [
            'kind' => (string) $row['kind'],
            'id' => (string) $row['id'],
            'property' => (string) $row['property'],
            'locale' => (string) $row['locale'],
        ], $rows));
    }
}

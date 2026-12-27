<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Catalog\Application\Product\CatalogReferencesInterface;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * Products and variants; media and pages are checked by Sulu, which decorates this.
 *
 * @internal
 */
final readonly class DoctrineCatalogReferences implements CatalogReferencesInterface
{
    private const array ENTITIES = [
        'product' => Product::class,
        'variant' => Variant::class,
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[\Override]
    public function missing(string $kind, array $ids): array
    {
        $entity = self::ENTITIES[$kind] ?? null;
        if ($entity === null || $ids === []) {
            return $entity === null ? $ids : [];
        }
        $found = $this->entityManager->createQueryBuilder()
            ->select('item.id')
            ->from($entity, 'item')
            ->where('item.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getSingleColumnResult();

        return array_values(array_diff($ids, $found));
    }
}

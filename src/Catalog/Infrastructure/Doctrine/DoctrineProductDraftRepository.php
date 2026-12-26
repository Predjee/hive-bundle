<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Yiggle\Hive\Catalog\Domain\Model\ProductDraft;
use Yiggle\Hive\Catalog\Domain\Repository\ProductDraftRepositoryInterface;

/**
 * @internal
 */
final readonly class DoctrineProductDraftRepository implements ProductDraftRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[\Override]
    public function get(string $productId, string $locale): ?ProductDraft
    {
        return $this->entityManager->find(ProductDraft::class, [
            'productId' => $productId,
            'locale' => $locale,
        ]);
    }

    #[\Override]
    public function save(ProductDraft $draft): void
    {
        $this->entityManager->persist($draft);
        $this->entityManager->flush();
    }

    #[\Override]
    public function remove(string $productId, ?string $locale = null): void
    {
        foreach ($this->entityManager->getRepository(ProductDraft::class)->findBy([
            'productId' => $productId,
        ] + ($locale === null ? [] : [
            'locale' => $locale,
        ])) as $draft) {
            $this->entityManager->remove($draft);
        }
        $this->entityManager->flush();
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Reference;

use Sulu\Bundle\MediaBundle\Entity\MediaInterface;
use Sulu\Bundle\MediaBundle\Entity\MediaRepositoryInterface;
use Sulu\Page\Domain\Repository\PageRepositoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;
use Yiggle\Hive\Catalog\Application\Product\CatalogReferencesInterface;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\MediaType;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\PageType;

/**
 * Adds Sulu media and pages to what a value may point to.
 *
 * @internal
 */
#[AsDecorator(CatalogReferencesInterface::class)]
final readonly class SuluCatalogReferences implements CatalogReferencesInterface
{
    public function __construct(
        #[AutowireDecorated]
        private CatalogReferencesInterface $inner,
        private MediaRepositoryInterface $media,
        private ?PageRepositoryInterface $pages = null,
    ) {
    }

    #[\Override]
    public function missing(string $kind, array $ids): array
    {
        return match ($kind) {
            MediaType::REFERENCE => array_values(array_filter($ids, fn (string $id): bool => ! $this->media->findMediaById((int) $id) instanceof MediaInterface)),
            PageType::REFERENCE => $this->missingPages($ids),
            default => $this->inner->missing($kind, $ids),
        };
    }

    /**
     * Without Sulu's pages none can be linked.
     *
     * @param list<string> $ids
     *
     * @return list<string>
     */
    private function missingPages(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        if ($this->pages === null) {
            return $ids;
        }

        return $this->pages->countBy([
            'uuids' => $ids,
        ]) === \count(array_unique($ids)) ? [] : $ids;
    }
}

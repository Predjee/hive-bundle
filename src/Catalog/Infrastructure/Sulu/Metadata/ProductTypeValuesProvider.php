<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * @internal
 */
final readonly class ProductTypeValuesProvider
{
    public function __construct(
        private ProductTypeRepositoryInterface $productTypes,
        private RequestStack $requestStack,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $locale = $this->requestStack->getMainRequest()?->getLocale() ?? 'en';
        $values = array_map(static fn (ProductType $type): array => [
            'name' => $type->getId(),
            'title' => $type->getLabels()->in($locale) ?? $type->getLabels()->first(),
        ], $this->productTypes->all());
        usort($values, static fn (array $a, array $b): int => strnatcasecmp($a['title'], $b['title']));

        return $values;
    }
}

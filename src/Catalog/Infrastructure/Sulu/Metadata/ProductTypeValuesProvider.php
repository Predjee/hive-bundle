<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilterOptions;

/**
 * Every product type, for a property that only links some of them.
 *
 * @internal
 */
final readonly class ProductTypeValuesProvider
{
    public function __construct(
        private ProductListFilterOptions $options,
        private RequestStack $requestStack,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $types = $this->options->productTypes($this->requestStack->getMainRequest()?->getLocale() ?? $this->defaultLocale);

        return array_map(static fn (string $id, string $label): array => [
            'name' => $id,
            'title' => $label,
        ], array_keys($types), array_values($types));
    }
}

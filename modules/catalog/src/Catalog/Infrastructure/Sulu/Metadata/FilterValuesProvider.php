<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Search\SearchNumbers;
use Yiggle\Hive\Catalog\Application\Stock\StockUse;
use Yiggle\Hive\Catalog\Application\Website\CatalogFilter;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * The filters a category page can offer: the numbers other slices add, every property visitors filter on, then the
 * stock checkbox.
 *
 * @internal
 */
final readonly class FilterValuesProvider
{
    public function __construct(
        private AttributeRepositoryInterface $attributes,
        private TranslatorInterface $translator,
        private RequestStack $requestStack,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
        private SearchNumbers $numbers,
        private StockUse $stock = new StockUse(),
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $locale = $this->requestStack->getMainRequest()?->getLocale() ?? $this->defaultLocale;
        $filterable = array_values(array_filter($this->attributes->all(), static fn (Attribute $attribute): bool => $attribute->getFiltering()->isOn()));

        $added = [];
        foreach ($this->numbers->added() as $key => $number) {
            $added[] = [
                'name' => $key,
                'title' => $number->label($locale),
            ];
        }

        return [
            ...$added,
            ...array_map(static fn (Attribute $attribute): array => [
                'name' => $attribute->getCode()->value,
                'title' => $attribute->getLabels()->in($locale) ?? $attribute->getLabels()->first(),
            ], $filterable),
            ...($this->stock->shown ? [[
                'name' => CatalogFilter::AVAILABLE,
                'title' => $this->translator->trans('yiggle_hive.catalog.category.filter_available', [], 'admin'),
            ]] : []),
        ];
    }
}

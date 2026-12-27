<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * The numbers products are filtered and sorted on: what other slices add, and the properties that have a search slot.
 *
 * @internal
 */
final readonly class SearchNumbers
{
    /**
     * @param iterable<CatalogNumberInterface> $added
     */
    public function __construct(
        private AttributeRepositoryInterface $attributes,
        #[AutowireIterator(CatalogNumberInterface::class)]
        private iterable $added = [],
    ) {
    }

    /**
     * @return array<string, CatalogNumberInterface> what other slices add, by key
     */
    public function added(): array
    {
        $numbers = [];
        foreach ($this->added as $number) {
            $numbers[$number::key()] = $number;
        }

        return $numbers;
    }

    /**
     * The index field to filter on; null for what is no filterable number (any more).
     */
    public function field(string $code): ?string
    {
        if (isset($this->added()[$code])) {
            return CatalogIndexFields::added($code);
        }
        $slot = $this->slot($code);

        return $slot === null ? null : CatalogIndexFields::number($slot);
    }

    /**
     * The index field to sort on.
     */
    public function sortField(string $code): ?string
    {
        if (isset($this->added()[$code])) {
            return CatalogIndexFields::sortAdded($code);
        }
        $slot = $this->slot($code);

        return $slot === null ? null : CatalogIndexFields::sortNumber($slot);
    }

    /**
     * @return array<string, int|list<int>> the index fields of what other slices add to a product
     */
    public function document(Product $product): array
    {
        $active = array_values(array_filter($product->getVariants(), static fn (Variant $variant): bool => $variant->isEnabled()));
        $items = $product->getProductType()->hasVariants() ? array_map(static fn (Variant $variant): string => $variant->getId(), $active) : [$product->getId()];
        $fields = [];
        foreach ($this->added() as $key => $number) {
            $values = array_values(array_unique($number->of($product->getId(), $items)));
            if ($values !== []) {
                $fields[CatalogIndexFields::added($key)] = $values;
                $fields[CatalogIndexFields::sortAdded($key)] = min($values);
            }
        }

        return $fields;
    }

    private function slot(string $code): ?int
    {
        return $this->attributes->getByCode($code)?->getFiltering()->searchSlot();
    }
}

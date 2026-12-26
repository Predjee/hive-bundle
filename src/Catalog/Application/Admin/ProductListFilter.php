<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

/**
 * What the product list is narrowed to: the list's own filters, also used to act on every product they match. Within
 * one filter any chosen value matches; the filters together must all match.
 *
 * @internal
 */
final readonly class ProductListFilter
{
    public const string PRODUCT_TYPE = 'productType';

    public const string ENABLED = 'enabled';

    public const string COMPLETE = 'complete';

    public const string CATEGORY = 'category';

    public const string STOCK = 'stock';

    public const string DRAFT = 'draft';

    public const string PROPERTY_PREFIX = 'property_';

    public const string YES = 'yes';

    public const string NO = 'no';

    /**
     * @param list<string>       $productTypeIds
     * @param list<string>       $categoryIds    a product placed in one of them or below matches
     * @param list<list<string>> $choices        per property, the choice ids of which the product has one
     */
    public function __construct(
        public array $productTypeIds = [],
        public array $categoryIds = [],
        public array $choices = [],
        public ProductStanding $standing = new ProductStanding(),
    ) {
    }

    /**
     * The same filter, also narrowed to where the products stand.
     */
    public function standing(ProductStanding $standing): self
    {
        return new self($this->productTypeIds, $this->categoryIds, $this->choices, $this->standing->and($standing));
    }

    /**
     * Never wider than these product types, for a field that takes only some; an empty list takes them all.
     *
     * @param list<string> $productTypeIds
     */
    public function within(array $productTypeIds): self
    {
        $left = $this->productTypeIds === [] ? $productTypeIds : array_values(array_intersect($this->productTypeIds, $productTypeIds));

        return $productTypeIds === [] ? $this : new self($left === [] ? $productTypeIds : $left, $this->categoryIds, $this->choices, $this->standing);
    }

    /**
     * From Sulu's list request: `filter[productType]=a,b`, `filter[enabled]=yes`, `filter[property_colour]=…`.
     *
     * @param array<array-key, mixed> $filter
     */
    public static function fromList(array $filter): self
    {
        $choices = [];
        foreach ($filter as $key => $value) {
            if (str_starts_with((string) $key, self::PROPERTY_PREFIX) && self::values($value) !== []) {
                $choices[] = self::values($value);
            }
        }

        $standing = new ProductStanding(self::yesNo($filter[self::ENABLED] ?? null), self::yesNo($filter[self::COMPLETE] ?? null), StockStanding::tryFrom(implode(',', self::values($filter[self::STOCK] ?? null))), self::yesNo($filter[self::DRAFT] ?? null) === true);

        return new self(self::values($filter[self::PRODUCT_TYPE] ?? null), self::values($filter[self::CATEGORY] ?? null), $choices, $standing);
    }

    /**
     * @return list<string> the choice ids of every property filter
     */
    public function choiceIds(): array
    {
        return array_values(array_merge(...$this->choices));
    }

    /**
     * @return list<string>
     */
    private static function values(mixed $value): array
    {
        $values = \is_array($value) ? $value : explode(',', \is_string($value) ? $value : '');

        return array_values(array_filter(array_map(static fn (mixed $one): string => \is_scalar($one) ? trim((string) $one) : '', $values), static fn (string $one): bool => $one !== ''));
    }

    /**
     * Both or neither chosen is no filter.
     */
    private static function yesNo(mixed $value): ?bool
    {
        $values = self::values($value);

        return \count(array_unique($values)) === 1 ? $values[0] === self::YES : null;
    }
}

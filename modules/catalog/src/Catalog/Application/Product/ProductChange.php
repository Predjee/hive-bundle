<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\ProductOrigin;

/**
 * A change to a product in one locale. The admin sends the whole product, an import or bulk edit only the fields
 * it changes: a field left out keeps what the product has, `variants` given replaces the list.
 *
 * @internal
 */
final readonly class ProductChange
{
    /**
     * @param array<array-key, mixed> $fields `sku`, `externalId`, `enabled`, `stock`, `values`, `variants`, `categories`
     */
    private function __construct(
        public string $locale,
        private array $fields,
    ) {
    }

    /**
     * @param array<array-key, mixed> $fields
     */
    public static function of(array $fields, string $locale): self
    {
        return new self($locale, $fields);
    }

    /**
     * Without what the product's source fills in, so a save, an import or a copy leaves that alone. The writers leave
     * its values and variants alone themselves.
     */
    public function beside(ProductOrigin $origin): self
    {
        if ($origin->source === null) {
            return $this;
        }
        $owned = array_filter([ProductOrigin::SKU, ProductOrigin::ENABLED, ProductOrigin::CATEGORIES], $origin->owns(...));

        return new self($this->locale, array_diff_key($this->fields, array_flip(['externalId', ...$owned])));
    }

    /**
     * Whether the field was given, so a null value means "clear" rather than "keep".
     */
    public function has(string $field): bool
    {
        return \array_key_exists($field, $this->fields);
    }

    /**
     * With this article number, for a product that was given none.
     */
    public function numbered(string $sku): self
    {
        return new self($this->locale, [
            ...$this->fields,
            'sku' => $sku,
        ]);
    }

    public function sku(): ?string
    {
        return ChangeFields::text($this->fields, 'sku');
    }

    public function externalId(): ?string
    {
        return ChangeFields::text($this->fields, 'externalId');
    }

    public function enabled(): ?bool
    {
        return ChangeFields::flag($this->fields, 'enabled');
    }

    public const array SEARCH_FIELDS = ['seoTitle', 'seoDescription', 'seoSlug', 'seoNoIndex', 'seoHideInSitemap'];

    /**
     * Whether the change speaks about search engines at all; a field left out keeps what it was.
     */
    public function hasSearchFields(): bool
    {
        return array_any(self::SEARCH_FIELDS, $this->has(...));
    }

    public function text(string $field): ?string
    {
        return ChangeFields::text($this->fields, $field);
    }

    public function flag(string $field): ?bool
    {
        return ChangeFields::flag($this->fields, $field);
    }

    /**
     * The count of a product without variants; check `has('stock')` first, as null stops counting.
     *
     * @throws CatalogRuleViolation
     */
    public function stock(): ?int
    {
        return ChangeFields::count($this->fields, 'stock');
    }

    /**
     * The counts the variant rows give, by row position as `variants()` lists them; a row without one is left out, so
     * its count is kept.
     *
     * @return array<int, ?int>
     *
     * @throws CatalogRuleViolation
     */
    public function variantStock(): array
    {
        $rows = \is_array($this->fields['variants'] ?? null) ? array_values(array_filter($this->fields['variants'], is_array(...))) : [];
        $counts = [];
        foreach ($rows as $position => $row) {
            if (\array_key_exists('stock', $row)) {
                $counts[$position] = ChangeFields::count($row, 'stock');
            }
        }

        return $counts;
    }

    /**
     * @return array<array-key, mixed> by property code, as each property's kind reads them
     */
    public function values(): array
    {
        return ChangeFields::map($this->fields, 'values');
    }

    /**
     * @return list<VariantChange>|null null keeps the variants there are
     */
    public function variants(): ?array
    {
        $rows = $this->fields['variants'] ?? null;

        return \is_array($rows) ? array_values(array_map(
            fn (array $row): VariantChange => VariantChange::of($row, $this->locale),
            array_filter($rows, is_array(...)),
        )) : null;
    }

    /**
     * @return list<string>|null category ids in order; null keeps where the product is placed
     */
    public function categories(): ?array
    {
        $ids = $this->fields['categories'] ?? null;

        return \is_array($ids) ? array_values(array_filter($ids, is_string(...))) : null;
    }
}

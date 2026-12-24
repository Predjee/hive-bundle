<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

/**
 * A change to a product in one locale. The admin sends the whole product, an import or bulk edit only the fields
 * it changes: a field left out keeps what the product has, `variants` given replaces the list.
 *
 * @internal
 */
final readonly class ProductChange
{
    /**
     * @param array<array-key, mixed> $fields `sku`, `externalId`, `enabled`, `values`, `variants`, `categories`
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
     * Whether the field was given, so a null value means "clear" rather than "keep".
     */
    public function has(string $field): bool
    {
        return \array_key_exists($field, $this->fields);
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

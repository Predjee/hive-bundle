<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

/**
 * One column of an export or import. Its key is the header: an identity column's name, or a property's code with
 * `.part` for a part of a value and `@locale` for a translated value. Kept as plain data, so a job can carry it.
 *
 * @internal
 */
final readonly class TransferColumn
{
    public const string EXTERNAL_ID = 'external_id';

    public const string SKU = 'sku';

    public const string PRODUCT_TYPE = 'product_type';

    public const string PARENT = 'parent';

    public const string ENABLED = 'enabled';

    public const string CATEGORIES = 'categories';

    /**
     * Units on hand; an empty cell is not counted, so an exported file imports again without change.
     */
    public const string STOCK = 'stock';

    public const array IDENTITY = [self::EXTERNAL_ID, self::SKU, self::PRODUCT_TYPE, self::PARENT, self::ENABLED, self::STOCK, self::CATEGORIES];

    /**
     * @param string|null $property the property's code, null for an identity column
     * @param string      $field    the product form's field it reads and writes
     */
    public function __construct(
        public string $key,
        public string $label,
        public ?string $property = null,
        public string $field = '',
        public ?string $locale = null,
        public CellShape $shape = new CellShape(),
    ) {
    }

    /**
     * A field another slice keeps with each product and variant: neither a property nor one of the product's texts per
     * language.
     */
    public function isItemField(): bool
    {
        return $this->property === null && $this->field !== '' && $this->locale === null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'shape' => $this->shape->toArray(),
        ] + get_object_vars($this);
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) ($data['key'] ?? ''),
            (string) ($data['label'] ?? ''),
            \is_string($data['property'] ?? null) ? $data['property'] : null,
            (string) ($data['field'] ?? ''),
            \is_string($data['locale'] ?? null) ? $data['locale'] : null,
            CellShape::fromArray(\is_array($data['shape'] ?? null) ? $data['shape'] : []),
        );
    }
}

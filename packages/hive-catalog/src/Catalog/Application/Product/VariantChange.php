<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

/**
 * A variant in one locale: added when it has no id, changed when it has one.
 *
 * @internal
 */
final readonly class VariantChange
{
    /**
     * @param array<array-key, mixed> $values by property code
     */
    private function __construct(
        public string $locale,
        public ?string $id,
        public ?string $sku,
        public ?string $externalId,
        public bool $enabled,
        public array $values,
    ) {
    }

    /**
     * @param array<array-key, mixed> $fields `id`, `sku`, `externalId`, `enabled`, `values`
     */
    public static function of(array $fields, string $locale): self
    {
        return new self(
            $locale,
            ChangeFields::text($fields, 'id'),
            ChangeFields::text($fields, 'sku'),
            ChangeFields::text($fields, 'externalId'),
            ChangeFields::flag($fields, 'enabled') ?? true,
            ChangeFields::map($fields, 'values'),
        );
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Application\Admin\AdminInput;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Domain\Model\Product;

/**
 * Copies a product's translated values, and its variants', from one language to another: only into empty values,
 * or over every value when asked. Values that are not translated are the same in every language already.
 *
 * @internal
 */
final readonly class ProductLanguages
{
    private const array IDENTITY = ['sku', 'enabled', 'externalId'];

    public function __construct(
        private ProductFormData $data,
        private ProductWriter $writer,
        private VariantWriter $variants,
    ) {
    }

    public function copy(Product $product, string $from, string $to, bool $overwrite): void
    {
        $translated = $this->translatedFields($product);
        $source = $this->data->of($product, $from);
        $target = $this->data->of($product, $to);
        $values = self::copied($source, $target, $translated, $overwrite);
        if ($values !== []) {
            $this->writer->apply($product, AdminInput::of(ProductFormData::input($values), $to));
        }
        foreach ($product->getVariants() as $index => $variant) {
            $row = \is_array($target['variants'][$index] ?? null) ? $target['variants'][$index] : [];
            $values = self::copied(\is_array($source['variants'][$index] ?? null) ? $source['variants'][$index] : [], $row, $translated, $overwrite);
            if ($values !== []) {
                $this->variants->put($product, $variant, AdminInput::of(ProductFormData::input($values + array_intersect_key($row, array_flip(self::IDENTITY))), $to));
            }
        }
    }

    /**
     * @param array<array-key, mixed> $source
     * @param array<array-key, mixed> $target
     * @param list<string>            $translated form field prefixes of translated properties
     *
     * @return array<string, mixed>
     */
    private static function copied(array $source, array $target, array $translated, bool $overwrite): array
    {
        $values = [];
        foreach ($source as $field => $value) {
            $field = (string) $field;
            if (! self::isTranslated($field, $translated) || self::isEmpty($value) || (! $overwrite && ! self::isEmpty($target[$field] ?? null))) {
                continue;
            }
            $values[$field] = $value;
        }

        return $values;
    }

    /**
     * @param list<string> $translated
     */
    private static function isTranslated(string $field, array $translated): bool
    {
        return array_any($translated, static fn (string $prefix): bool => $field === $prefix || str_starts_with($field, $prefix . '__'));
    }

    private static function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    /**
     * @return list<string>
     */
    private function translatedFields(Product $product): array
    {
        $fields = [];
        foreach ($product->getProductType()->getAttributes() as $link) {
            if ($link->getAttribute()->isTranslatable()) {
                $fields[] = ProductFormData::field($link->getAttribute()->getCode()->value);
            }
        }

        return $fields;
    }
}

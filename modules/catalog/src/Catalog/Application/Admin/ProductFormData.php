<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Product\ProductSearchTexts;
use Yiggle\Hive\Catalog\Application\Product\ProductValues;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\StockRepositoryInterface;

/**
 * The product form's data. A value is the field `value_<code>`; a value of several parts is one field per part,
 * `value_<code>__<part>`. A variant shows only its own values: an empty field of an overridable property reads the
 * product's value.
 *
 * @internal
 */
final readonly class ProductFormData
{
    private const string PREFIX = 'value_';

    private const string PART = '__';

    public function __construct(
        private ProductValues $values,
        private Placements $placements,
        private StockRepositoryInterface $stock,
        private ProductSearchTexts $searchTexts,
        private ProductExtensions $extensions,
    ) {
    }

    public static function field(string $code, ?string $part = null): string
    {
        return self::PREFIX . $code . ($part === null || $part === '' ? '' : self::PART . $part);
    }

    /**
     * The property a form field belongs to; null for a field of the product itself.
     */
    public static function codeOf(string $field): ?string
    {
        return str_starts_with($field, self::PREFIX) ? explode(self::PART, substr($field, \strlen(self::PREFIX)), 2)[0] : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function of(Product $product, string $locale): array
    {
        $stock = $this->stock->ofProduct($product->getId());
        $items = $this->extensions->ofItems($product, $locale);

        return $this->extensions->ofProduct($product, $locale) + $items[$product->getId()] + $this->searchTexts->formOf($product, $locale) + [
            'id' => $product->getId(),
            'productType' => $product->getProductType()->getId(),
            'hasVariants' => $product->getProductType()->hasVariants(),
            'sku' => $product->getSku(),
            'enabled' => $product->isEnabled(),
            'stock' => $stock[$product->getId()] ?? null,
            'externalId' => $product->getExternalId(),
            'categories' => $this->placements->categoriesOf($product),
            'variants' => array_map(fn (Variant $variant): array => [
                'type' => CatalogAdminKeys::VARIANT_BLOCK,
                'id' => $variant->getId(),
                'sku' => $variant->getSku(),
                'enabled' => $variant->isEnabled(),
                'stock' => $stock[$variant->getId()] ?? null,
                'externalId' => $variant->getExternalId(),
            ] + $items[$variant->getId()] + self::flatten($this->values->normalised($product, $variant, $locale, false)), $product->getVariants()),
        ] + self::flatten($this->values->normalised($product, null, $locale));
    }

    /**
     * The form's fields as the product writer takes them.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public static function input(array $payload): array
    {
        unset($payload['hasVariants'], $payload['variantMaker'], $payload['draftSavedAt'], $payload['liveWhenOpened'], $payload['mayPublish']);
        $input = [];
        $values = [];
        foreach ($payload as $key => $value) {
            if (str_starts_with($key, self::PREFIX)) {
                $values = self::addValue($values, substr($key, \strlen(self::PREFIX)), $value);
                continue;
            }
            $input[$key] = $key === 'variants' ? self::rows($value) : $value;
        }

        return $values === [] ? $input : $input + [
            'values' => $values,
        ];
    }

    /**
     * The product page as saved: Sulu leaves an emptied field out, so a count or search engine text missing from the
     * page or a variant row is empty. Imports and bulk changes use `input()`, where a missing count is kept.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public static function saved(array $payload): array
    {
        $input = self::input($payload) + [
            'stock' => null,
        ] + array_fill_keys(ProductChange::SEARCH_FIELDS, null);
        if (\is_array($input['variants'] ?? null)) {
            $input['variants'] = array_map(static fn (mixed $row): mixed => \is_array($row) ? $row + [
                'stock' => null,
            ] : $row, $input['variants']);
        }

        return $input;
    }

    private static function rows(mixed $rows): mixed
    {
        return \is_array($rows) ? array_map(static fn (mixed $row): mixed => \is_array($row) ? self::input($row) : $row, $rows) : $rows;
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return array<array-key, mixed>
     */
    private static function addValue(array $values, string $field, mixed $value): array
    {
        [$code, $part] = array_pad(explode(self::PART, $field, 2), 2, null);
        if ($part === null) {
            $values[$code] = $value;

            return $values;
        }
        $current = \is_array($values[$code] ?? null) ? $values[$code] : [];
        $values[$code] = $current + [
            $part => $value,
        ];

        return $values;
    }

    /**
     * @param array<string, mixed> $values by property code
     *
     * @return array<string, mixed>
     */
    private static function flatten(array $values): array
    {
        $fields = [];
        foreach ($values as $code => $value) {
            if (\is_array($value) && ! array_is_list($value) && ! \array_key_exists('ids', $value)) {
                foreach ($value as $part => $partValue) {
                    $fields[self::field($code, (string) $part)] = $partValue;
                }
                continue;
            }
            $fields[self::field($code)] = $value;
        }

        return $fields;
    }
}

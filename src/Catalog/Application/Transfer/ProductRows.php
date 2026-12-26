<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * A product as rows of cells: its own row, then a row per variant that names the product as its parent.
 *
 * @internal
 */
final readonly class ProductRows
{
    public function __construct(
        private ProductFormData $data,
        private CategoryRepositoryInterface $categories,
        private LinkedItemCells $links,
    ) {
    }

    /**
     * @param array<string, TransferColumn> $columns
     * @param list<string>                  $locales the first holds the values that are not translated
     *
     * @return list<list<string>>
     */
    public function of(Product $product, array $columns, array $locales): array
    {
        $forms = [];
        foreach ($locales as $locale) {
            $forms[$locale] = $this->data->of($product, $locale);
        }
        $main = $forms[$locales[0]];
        $identity = [
            TransferColumn::EXTERNAL_ID => (string) $product->getExternalId(),
            TransferColumn::SKU => (string) $product->getSku(),
            TransferColumn::PRODUCT_TYPE => $product->getProductType()->getCode()->value,
            TransferColumn::PARENT => '',
            TransferColumn::ENABLED => $product->isEnabled() ? '1' : '0',
            TransferColumn::STOCK => self::count($main['stock'] ?? null),
            TransferColumn::CATEGORIES => implode(CellCodec::SEPARATOR, $this->categoryKeys($main['categories'] ?? [])),
        ];
        $rows = [$this->row($columns, $identity, static fn (string $locale): array => $forms[$locale] ?? [], $locales[0])];
        $parent = $product->getExternalId() ?? (string) $product->getSku();
        foreach (\is_array($main['variants'] ?? null) ? array_keys($main['variants']) : [] as $index) {
            $rows[] = $this->variantRow($columns, $forms, $index, $locales[0], [
                TransferColumn::PRODUCT_TYPE => $identity[TransferColumn::PRODUCT_TYPE],
                TransferColumn::PARENT => $parent,
            ]);
        }

        return $rows;
    }

    /**
     * @param array<string, TransferColumn>       $columns
     * @param array<string, array<string, mixed>> $forms   the product's form data by locale
     * @param array<string, string>               $shared  the identity cells a variant takes from its product
     *
     * @return list<string>
     */
    private function variantRow(array $columns, array $forms, int|string $index, string $mainLocale, array $shared): array
    {
        $variant = static fn (string $locale): array => \is_array($forms[$locale]['variants'][$index] ?? null) ? $forms[$locale]['variants'][$index] : [];
        $main = $variant($mainLocale);

        return $this->row($columns, $shared + [
            TransferColumn::EXTERNAL_ID => (string) ($main['externalId'] ?? ''),
            TransferColumn::SKU => (string) ($main['sku'] ?? ''),
            TransferColumn::ENABLED => ($main['enabled'] ?? true) ? '1' : '0',
            TransferColumn::STOCK => self::count($main['stock'] ?? null),
        ], $variant, $mainLocale);
    }

    private static function count(mixed $onHand): string
    {
        return \is_int($onHand) ? (string) $onHand : '';
    }

    /**
     * @param array<string, TransferColumn>        $columns
     * @param array<string, string>                $identity
     * @param \Closure(string): array<string, mixed> $form    the form data in a locale
     *
     * @return list<string>
     */
    private function row(array $columns, array $identity, \Closure $form, string $mainLocale): array
    {
        $cells = [];
        foreach ($columns as $key => $column) {
            $value = $form($column->locale ?? $mainLocale)[$column->field] ?? null;
            $cells[] = match (true) {
                $column->property === null && $column->field === '' => $identity[$key] ?? '',
                $column->shape->links !== null => $this->links->toCell($value),
                default => CellCodec::toCell($column, $value),
            };
        }

        return $cells;
    }

    /**
     * A category by its external ID, or else its id.
     *
     * @return list<string>
     */
    private function categoryKeys(mixed $ids): array
    {
        $keys = [];
        foreach (\is_array($ids) ? $ids : [] as $id) {
            $category = \is_string($id) ? $this->categories->get($id) : null;
            if ($category instanceof Category) {
                $keys[] = $category->getExternalId() ?? $category->getId();
            }
        }

        return $keys;
    }
}

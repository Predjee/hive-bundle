<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Application\Admin\AdminInput;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * A product as the admin form holds it, in every site language, and the product made again from it with the same ids
 * for itself and its variants. This is what the trash keeps.
 *
 * @internal
 */
final readonly class ProductSnapshots
{
    private const array NOT_INPUT = ['id', 'productType', 'hasVariants', 'categories', 'variants', 'type'];

    public function __construct(
        private ProductFormData $data,
        private ContentLocalesInterface $locales,
        private ProductTypeRepositoryInterface $types,
        private ProductRepositoryInterface $products,
        private ProductWriter $writer,
        private VariantWriter $variants,
    ) {
    }

    /**
     * @return array{id: string, productType: string, locales: array<string, array<string, mixed>>}
     */
    public function take(Product $product): array
    {
        $locales = [];
        foreach ($this->locales->all() as $locale) {
            $locales[$locale] = $this->data->of($product, $locale);
        }

        return [
            'id' => $product->getId(),
            'productType' => $product->getProductType()->getCode()->value,
            'locales' => $locales,
        ];
    }

    /**
     * @param array<array-key, mixed> $snapshot
     *
     * @throws CatalogRuleViolation
     */
    public function restore(array $snapshot, \DateTimeImmutable $now): Product
    {
        $type = $this->types->getByCode((string) ($snapshot['productType'] ?? '')) ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.error.restore_type_gone');
        $id = \is_string($snapshot['id'] ?? null) && $snapshot['id'] !== '' ? $snapshot['id'] : null;
        $product = Product::create($type, $now, $id);
        $this->products->add($product);
        foreach (\is_array($snapshot['locales'] ?? null) ? $snapshot['locales'] : [] as $locale => $form) {
            $this->locale($product, \is_array($form) ? $form : [], (string) $locale);
        }

        return $product;
    }

    /**
     * @param array<array-key, mixed> $form
     */
    private function locale(Product $product, array $form, string $locale): void
    {
        $this->writer->apply($product, AdminInput::of(ProductFormData::input(array_diff_key($form, array_flip(self::NOT_INPUT))), $locale));
        foreach (\is_array($form['variants'] ?? null) ? $form['variants'] : [] as $row) {
            $this->variant($product, \is_array($row) ? $row : [], $locale);
        }
    }

    /**
     * @param array<array-key, mixed> $row
     */
    private function variant(Product $product, array $row, string $locale): void
    {
        $id = (string) ($row['id'] ?? '');
        $existing = array_find($product->getVariants(), static fn ($variant): bool => $variant->getId() === $id);
        $this->variants->put($product, $existing, AdminInput::of(ProductFormData::input(array_diff_key($row, array_flip(self::NOT_INPUT))), $locale), $id === '' ? null : $id);
    }

    /**
     * @param array<array-key, mixed> $snapshot
     *
     * @return list<string>
     */
    public static function categories(array $snapshot): array
    {
        $first = \is_array($snapshot['locales'] ?? null) ? reset($snapshot['locales']) : [];

        return \is_array($first) && \is_array($first['categories'] ?? null) ? array_values(array_filter($first['categories'], is_string(...))) : [];
    }
}

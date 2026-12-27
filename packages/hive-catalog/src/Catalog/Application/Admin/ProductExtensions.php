<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * What other slices and hosts keep with a product (ProductTabInterface) and with each sellable item
 * (ItemFieldsInterface), read and written with the product's form.
 *
 * @internal
 */
final readonly class ProductExtensions
{
    /**
     * @param iterable<ProductTabInterface>  $tabs
     * @param iterable<ItemFieldsInterface> $itemFields
     */
    public function __construct(
        #[AutowireIterator(ProductTabInterface::class)]
        private iterable $tabs = [],
        #[AutowireIterator(ItemFieldsInterface::class)]
        private iterable $itemFields = [],
    ) {
    }

    /**
     * @return array<string, mixed> the tabs' fields
     */
    public function ofProduct(Product $product, string $locale): array
    {
        $data = [];
        foreach ($this->tabs as $tab) {
            $data += $tab->read($product->getId(), $locale);
        }

        return $data;
    }

    /**
     * @return array<string, array<string, mixed>> the item fields by product and variant id
     */
    public function ofItems(Product $product, string $locale): array
    {
        $ids = [$product->getId(), ...array_map(static fn (Variant $variant): string => $variant->getId(), $product->getVariants())];
        $data = array_fill_keys($ids, []);
        foreach ($this->itemFields as $extension) {
            $values = $extension->read($product->getId(), $ids, $locale);
            foreach ($ids as $id) {
                $data[$id] += ($values[$id] ?? []) + self::empty($extension);
            }
        }

        return $data;
    }

    /**
     * Writes a whole product form after the product, so new variants have their ids; a row belongs to the variant at its
     * position.
     *
     * @param array<array-key, mixed> $form a field that is missing was emptied
     */
    public function save(Product $product, array $form, string $locale): void
    {
        $items = [
            $product->getId() => $form,
        ];
        $rows = \is_array($form['variants'] ?? null) ? array_values(array_filter($form['variants'], is_array(...))) : [];
        foreach ($product->getVariants() as $variant) {
            if (isset($rows[$variant->getPosition()])) {
                $items[$variant->getId()] = $rows[$variant->getPosition()];
            }
        }
        foreach ($this->itemFields as $extension) {
            $fields = self::empty($extension);
            foreach ($items as $id => $data) {
                $extension->write($product->getId(), $id, array_intersect_key($data, $fields) + $fields, $locale);
            }
        }
        // After the items, so a tab can go by their price.
        foreach ($this->tabs as $tab) {
            $tab->write($product->getId(), $form, $locale);
        }
    }

    /**
     * Writes what a product had when it went to the trash or was copied.
     *
     * @param array<array-key, mixed> $snapshot its form per language under `locales`
     */
    public function restore(Product $product, array $snapshot): void
    {
        foreach (\is_array($snapshot['locales'] ?? null) ? $snapshot['locales'] : [] as $locale => $form) {
            $this->save($product, \is_array($form) ? $form : [], (string) $locale);
        }
    }

    /**
     * Writes the fields a file has a column for.
     *
     * @param array<string, ?string> $cells by field
     */
    public function import(string $productId, string $itemId, array $cells, string $locale): void
    {
        foreach ($this->itemFields as $extension) {
            $given = array_intersect_key($cells, self::empty($extension));
            if ($given !== []) {
                $extension->write($productId, $itemId, $given, $locale);
            }
        }
    }

    /**
     * @return array<string, ItemField> by column
     */
    public function columns(): array
    {
        $columns = [];
        foreach ($this->itemFields as $extension) {
            foreach ($extension->fields() as $field) {
                if ($field->column !== null) {
                    $columns[$field->column] = $field;
                }
            }
        }

        return $columns;
    }

    /**
     * @return array<string, null>
     */
    private static function empty(ItemFieldsInterface $extension): array
    {
        return array_fill_keys(array_map(static fn (ItemField $field): string => $field->name, $extension->fields()), null);
    }
}

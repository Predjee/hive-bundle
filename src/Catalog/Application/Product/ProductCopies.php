<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Catalog\Application\Admin\ProductExtensions;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\Sku;

/**
 * A new product made from another: its values in every language and its categories, a new article number, and its
 * variants when asked, numbered from the new article number. What must stay unique (external IDs, unique values) is
 * left empty.
 *
 * @internal
 */
final readonly class ProductCopies
{
    public function __construct(
        private ProductSnapshots $snapshots,
        private VariantSkuPattern $skus,
        private Placements $placements,
        private ClockInterface $clock,
        private ProductExtensions $extensions,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function copy(Product $original, string $sku, bool $withVariants): Product
    {
        $sku = (Sku::optional($sku) ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.error.sku_required'))->value;
        $snapshot = $this->snapshots->take($original);
        $snapshot['id'] = '';
        $unique = $this->uniqueFields($original);
        $newIds = [];
        foreach ($original->getVariants() as $variant) {
            $newIds[$variant->getId()] = Uuid::v7()->toRfc4122();
        }
        foreach ($snapshot['locales'] as $locale => $form) {
            $form = array_diff_key($form, $unique);
            $variants = $withVariants && \is_array($form['variants'] ?? null) ? $form['variants'] : [];
            $snapshot['locales'][$locale] = [
                'sku' => $sku,
                'externalId' => null,
                'variants' => array_map(fn (mixed $row): array => $this->variantRow($original, \is_array($row) ? $row : [], $sku, $unique, $newIds), $variants),
            ] + $form;
        }
        $copy = $this->snapshots->restore($snapshot, $this->clock->now());
        $this->placements->placeProduct($copy, ProductSnapshots::categories($snapshot));
        $this->extensions->restore($copy, $snapshot);

        return $copy;
    }

    /**
     * @param array<array-key, mixed> $row
     * @param array<string, true>     $unique
     * @param array<string, string>   $newIds  the copy's variant id per original variant id, the same in every language
     *
     * @return array<array-key, mixed>
     */
    private function variantRow(Product $original, array $row, string $sku, array $unique, array $newIds): array
    {
        $variant = array_find($original->getVariants(), static fn ($one): bool => $one->getId() === ($row['id'] ?? null));
        $codes = $variant === null ? [] : $this->skus->axisCodes($original, $variant);
        $row = array_diff_key($row, $unique);
        $row['id'] = $newIds[(string) ($row['id'] ?? '')] ?? '';
        $row['externalId'] = null;
        $row['sku'] = $this->skus->sku(VariantSkuPattern::DEFAULT, $original, $codes, $sku)->value;

        return $row;
    }

    /**
     * @return array<string, true> the form fields of values that must stay unique
     */
    private function uniqueFields(Product $original): array
    {
        $fields = [];
        foreach ($original->getProductType()->getAttributes() as $link) {
            if ($link->getAttribute()->hasUniqueValues()) {
                $fields[ProductFormData::field($link->getAttribute()->getCode()->value)] = true;
            }
        }

        return $fields;
    }
}

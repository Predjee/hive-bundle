<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Application\Product\CompletenessRecorder;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Product\ProductWriter;
use Yiggle\Hive\Catalog\Application\Product\VariantChange;
use Yiggle\Hive\Catalog\Application\Product\VariantWriter;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Writes an imported row through the same writers as the product form, so the catalogue's rules hold.
 *
 * @internal
 */
final readonly class ImportWriter
{
    public function __construct(
        private ProductWriter $writer,
        private VariantWriter $variants,
        private ProductRepositoryInterface $products,
        private Placements $placements,
        private CompletenessRecorder $completeness,
        private WebsitePublicationInterface $website,
    ) {
    }

    /**
     * @param array<string, array<string, mixed>> $payloads the product form's input by locale, the main one first
     * @param list<string>|null                   $categoryIds null leaves the categories as they are
     *
     * @return Product|null the product written, null when there was nothing to write
     */
    public function product(?Product $product, ProductType $type, array $payloads, ?array $categoryIds): ?Product
    {
        foreach ($payloads as $locale => $payload) {
            if ($product === null) {
                $product = $this->writer->create($type, ProductChange::of($payload, $locale));
                $this->products->add($product);
                continue;
            }
            $this->writer->apply($product, ProductChange::of($payload, $locale));
        }
        if ($product === null) {
            return null;
        }
        if ($categoryIds !== null) {
            $this->placements->placeProduct($product, $categoryIds);
        }
        $this->website->productChanged($product);

        return $product;
    }

    /**
     * @param array<string, array<string, mixed>> $payloads
     */
    public function variant(Product $product, ?Variant $variant, array $payloads): ?Variant
    {
        foreach ($payloads as $locale => $payload) {
            $variant = $this->variants->put($product, $variant, VariantChange::of($payload, $locale));
        }
        // The product writer counts completeness on its own; a variant written alone does not.
        $this->completeness->refresh($product);
        $this->website->productChanged($product);

        return $variant;
    }
}

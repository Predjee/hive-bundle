<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Set;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;

/**
 * @internal
 */
final readonly class SetContents implements SetContentsInterface
{
    public function __construct(
        private SetPartsInterface $sets,
        private ProductDirectoryInterface $directory,
        private ProductViewsInterface $views,
    ) {
    }

    #[\Override]
    public function contents(array $itemIds, string $locale): array
    {
        $sets = $this->sets->of($itemIds);
        $partIds = SetParts::partIds($sets);
        $productIds = array_filter(array_combine($partIds, array_map($this->directory->productIdOf(...), $partIds)));
        $products = $productIds === [] ? [] : $this->views->ofProducts(array_values(array_unique($productIds)), $locale);

        return array_map(static function (array $parts) use ($productIds, $products): array {
            $contents = [];
            foreach ($parts as $partId => $units) {
                $product = $products[$productIds[$partId] ?? ''] ?? null;
                if ($product !== null) {
                    $contents[] = new SetContent($units, $product, array_find($product->variants, static fn (ProductView $variant): bool => $variant->itemId() === $partId) ?? $product);
                }
            }

            return $contents;
        }, $sets);
    }
}

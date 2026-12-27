<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Application\Admin\ProductExtensions;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductSeo;
use Yiggle\Hive\Catalog\Domain\Model\SearchAppearance;
use Yiggle\Hive\Catalog\Domain\Model\Stock;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\ProductSeoRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\StockRepositoryInterface;

/**
 * What a product keeps outside its values, for the trash: its stock per item, its search engine texts per language and
 * what other slices keep with it.
 *
 * @internal
 */
final readonly class ProductSideRecords
{
    public const string STOCK = 'stock';

    public const string SEO = 'seo';

    public function __construct(
        private StockRepositoryInterface $stock,
        private ProductSeoRepositoryInterface $seo,
        private ProductExtensions $extensions,
    ) {
    }

    /**
     * @return array{stock: array<string, int>, seo: array<string, array{title: ?string, description: ?string, noIndex: bool, hideInSitemap: bool, slug: ?string}>}
     */
    public function take(Product $product): array
    {
        $seo = [];
        foreach ($this->seo->ofProduct($product) as $locale => $row) {
            $appearance = $row->getAppearance();
            $seo[$locale] = [
                'title' => $appearance->title,
                'description' => $appearance->description,
                'noIndex' => $appearance->noIndex,
                'hideInSitemap' => $appearance->hideInSitemap,
                'slug' => $row->getSlug(),
            ];
        }

        return [
            self::STOCK => $this->stock->ofProduct($product->getId()),
            self::SEO => $seo,
        ];
    }

    /**
     * Variants made again keep their ids, so their counts find them; a count whose item is gone is left out.
     *
     * @param array<array-key, mixed> $snapshot
     *
     * @throws CatalogRuleViolation
     */
    public function restore(Product $product, array $snapshot): void
    {
        foreach (\is_array($snapshot[self::STOCK] ?? null) ? $snapshot[self::STOCK] : [] as $itemId => $onHand) {
            $this->restoreCount($product, (string) $itemId, $onHand);
        }
        foreach (\is_array($snapshot[self::SEO] ?? null) ? $snapshot[self::SEO] : [] as $locale => $texts) {
            if (\is_array($texts)) {
                $row = new ProductSeo($product, (string) $locale);
                $row->describe(SearchAppearance::of(self::text($texts['title'] ?? null), self::text($texts['description'] ?? null), ($texts['noIndex'] ?? false) === true, ($texts['hideInSitemap'] ?? false) === true), self::text($texts['slug'] ?? null));
                $this->seo->add($row);
            }
        }
        $this->extensions->restore($product, $snapshot);
    }

    /**
     * @throws CatalogRuleViolation
     */
    private function restoreCount(Product $product, string $itemId, mixed $onHand): void
    {
        $variant = array_find($product->getVariants(), static fn (Variant $variant): bool => $variant->getId() === $itemId);
        if (\is_int($onHand) && ($variant !== null || $itemId === $product->getId())) {
            $this->stock->add(Stock::count($product, $variant, $onHand));
        }
    }

    private static function text(mixed $value): ?string
    {
        return \is_string($value) ? $value : null;
    }
}

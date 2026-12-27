<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product;

use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductSeo;
use Yiggle\Hive\Catalog\Domain\Model\SearchAppearance;
use Yiggle\Hive\Catalog\Domain\Repository\ProductSeoRepositoryInterface;

/**
 * A product's search engine texts and URL part in the change's language, from its page or a file; a field left out
 * keeps what it was.
 *
 * @internal
 */
final readonly class ProductSearchTexts
{
    public function __construct(
        private ProductSeoRepositoryInterface $seo,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function apply(Product $product, ProductChange $change): void
    {
        if (! $change->hasSearchFields()) {
            return;
        }
        $row = $this->seo->get($product, $change->locale);
        if ($row === null) {
            $row = new ProductSeo($product, $change->locale);
            $this->seo->add($row);
        }
        $was = $row->getAppearance();
        $row->describe(SearchAppearance::of(
            $change->has('seoTitle') ? $change->text('seoTitle') : $was->title,
            $change->has('seoDescription') ? $change->text('seoDescription') : $was->description,
            $change->flag('seoNoIndex') ?? $was->noIndex,
            $change->flag('seoHideInSitemap') ?? $was->hideInSitemap,
        ), $change->has('seoSlug') ? $change->text('seoSlug') : $row->getSlug());
    }

    /**
     * The fields of a product's page in one language.
     *
     * @return array<string, scalar|null>
     */
    public function formOf(Product $product, string $locale): array
    {
        $row = $this->seo->get($product, $locale);
        $appearance = $row?->getAppearance() ?? SearchAppearance::none();

        return [
            'seoTitle' => $appearance->title,
            'seoDescription' => $appearance->description,
            'seoSlug' => $row?->getSlug(),
            'seoNoIndex' => $appearance->noIndex,
            'seoHideInSitemap' => $appearance->hideInSitemap,
        ];
    }
}

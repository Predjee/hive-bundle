<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Doctrine;

use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Application\Draft\ProductDrafts;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Product\ProductWriter;
use Yiggle\Hive\Catalog\Application\View\ProductPreviewInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewBuilder;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Applies the form to the product in memory, rolled back afterwards; input the save would refuse shows the product as
 * it is stored.
 *
 * @internal
 */
final readonly class DoctrineProductPreview implements ProductPreviewInterface
{
    private const array NOT_INPUT = ['id', 'productType'];

    public function __construct(
        private RolledBack $rolledBack,
        private ProductRepositoryInterface $products,
        private ProductWriter $writer,
        private ProductViewBuilder $views,
        private ProductDrafts $drafts,
    ) {
    }

    #[\Override]
    public function view(string $productId, array $form, string $locale): ?ProductView
    {
        return $this->rolledBack->run(function () use ($productId, $form, $locale): ?ProductView {
            $product = $this->products->get($productId);
            if ($product === null) {
                return null;
            }
            // Before anything is typed: what was saved and is not live yet.
            $form = $form === [] ? $this->drafts->form($product, $locale) : $form;
            try {
                $this->writer->apply($product, ProductChange::of(ProductFormData::saved(array_diff_key($form, array_flip(self::NOT_INPUT))), $locale));
            } catch (CatalogRuleViolation|InvalidAttributeInput) {
                $this->rolledBack->forget();
                $product = $this->products->get($productId) ?? $product;
            }

            return $this->views->build($product, null, $locale);
        });
    }
}

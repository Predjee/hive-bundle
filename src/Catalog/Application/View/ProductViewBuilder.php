<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\View;

use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Application\Product\CompletenessCalculator;
use Yiggle\Hive\Catalog\Application\Product\ProductValues;
use Yiggle\Hive\Catalog\Application\Product\ResolvedValue;
use Yiggle\Hive\Catalog\Application\Stock\Availability;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentationContext;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentedValue;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductSeo;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Catalog\Domain\Model\SearchAppearance;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Domain\Repository\ProductSeoRepositoryInterface;

/**
 * @internal
 */
final readonly class ProductViewBuilder
{
    public function __construct(
        private ProductValues $values,
        private AttributeTypeRegistry $types,
        private CompletenessCalculator $completeness,
        private LocaleChain $chain,
        private Availability $availability,
        private ProductSeoRepositoryInterface $seo,
    ) {
    }

    public function build(Product $product, ?Variant $variant, string $locale): ProductView
    {
        return $this->viewWith($product, $variant, $locale, $this->availability->of($product), $this->seo->get($product, $locale));
    }

    /**
     * Without a variant chosen, with one read of the stock and one of the search texts for all of them.
     *
     * @param list<Product> $products
     *
     * @return array<string, ProductView> by product id
     */
    public function buildAll(array $products, string $locale): array
    {
        if ($products === []) {
            return [];
        }
        $available = $this->availability->ofAll($products);
        $seo = $this->seo->inLocale($products, $locale);
        $views = [];
        foreach ($products as $product) {
            $views[$product->getId()] = $this->viewWith($product, null, $locale, $available[$product->getId()], $seo[$product->getId()] ?? null);
        }

        return $views;
    }

    /**
     * @param array{product: bool, variants: array<string, bool>} $available
     */
    private function viewWith(Product $product, ?Variant $variant, string $locale, array $available, ?ProductSeo $seo): ProductView
    {
        return $this->view($product, $variant, $locale, [
            ...$available,
            'search' => $seo?->getAppearance(),
            'slug' => $seo?->getSlug(),
        ]);
    }

    /**
     * Variants share their product's search engine texts and address.
     *
     * @param array{product: bool, variants: array<string, bool>, search: ?SearchAppearance, slug: ?string} $available
     */
    private function view(Product $product, ?Variant $variant, string $locale, array $available): ProductView
    {
        $presented = [];
        foreach ($this->resolved($product, $variant, $locale) as $code => [$resolved, $foundIn]) {
            $attribute = $resolved->attribute;
            $value = $resolved->value->isEmpty()
                ? PresentedValue::none()
                : $this->types->get($attribute->getType())->present($resolved->value, new PresentationContext($attribute->getSettings(), $foundIn, self::choiceLabels($attribute, $foundIn)));
            $label = $attribute->getLabels()->in($locale) ?? $attribute->getLabels()->first();
            $presented[$code] = new ViewedValue($code, $label, $value, $product->getProductType()->find($attribute)?->getRole(), $attribute->getType());
        }

        return new ProductView(
            new ProductIdentity($product->getId(), $variant?->getId(), $product->getProductType()->getCode()->value, $variant?->getSku() ?? $product->getSku(), $variant?->isEnabled() ?? $product->isEnabled(), array_map(static fn (ProductTypeAttribute $axis): string => $axis->getAttribute()->getCode()->value, $product->getProductType()->getAxes())),
            $locale,
            $this->completeness->score($product, $variant, $locale),
            $presented,
            $variant === null ? array_map(fn (Variant $one): ProductView => $this->view($product, $one, $locale, $available), $product->getVariants()) : [],
            new ProductListing($variant === null ? $available['product'] : ($available['variants'][$variant->getId()] ?? true), $available['search'], $available['slug'], $this->availability->isShown()),
        );
    }

    /**
     * Each value from the first locale of the chain that has it.
     *
     * @return array<string, array{ResolvedValue, string}> by code, with the locale it was found in
     */
    private function resolved(Product $product, ?Variant $variant, string $locale): array
    {
        $resolved = [];
        foreach ($this->chain->of($locale) as $candidate) {
            foreach ($this->values->of($product, $variant, $candidate) as $code => $value) {
                if (! isset($resolved[$code]) || ($resolved[$code][0]->value->isEmpty() && ! $value->value->isEmpty())) {
                    $resolved[$code] = [$value, $candidate];
                }
            }
        }

        return $resolved;
    }

    /**
     * @return array<string, string> option id => label
     */
    private static function choiceLabels(Attribute $attribute, string $locale): array
    {
        $labels = [];
        foreach ($attribute->getChoices() as $choice) {
            $labels[$choice->getId()] = $choice->getLabels()->in($locale) ?? $choice->getLabels()->first();
        }

        return $labels;
    }
}

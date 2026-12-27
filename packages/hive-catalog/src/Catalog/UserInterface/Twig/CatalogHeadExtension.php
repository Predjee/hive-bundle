<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Twig;

use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Domain\Model\SearchAppearance;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * What the head of a product or category page tells search engines and social networks: its address, its address
 * in every language it has a page in, a category's search engine texts, and a product as schema.org data.
 *
 * @internal
 */
final class CatalogHeadExtension extends AbstractExtension
{
    private const array RESOURCE_KEYS = [
        'product' => CatalogAdminKeys::RESOURCE_KEY_PRODUCTS,
        'category' => CatalogAdminKeys::RESOURCE_KEY_CATEGORIES,
    ];

    public function __construct(
        private readonly CatalogUrlsInterface $urls,
        private readonly ContentLocalesInterface $locales,
        private readonly CategoryRepositoryInterface $categories,
        private readonly RequestStack $requestStack,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_catalog_head', $this->head(...)),
            new TwigFunction('hive_category_search', $this->categorySearch(...)),
            new TwigFunction('hive_product_json_ld', $this->productJsonLd(...), [
                'is_safe' => ['html'],
            ]),
        ];
    }

    /**
     * @param 'product'|'category' $kind
     *
     * @return array{url: ?string, alternates: array<string, string>} absolute addresses; alternates by locale
     */
    public function head(string $kind, string $id): array
    {
        $resourceKey = self::RESOURCE_KEYS[$kind];
        $alternates = [];
        foreach ($this->locales->all() as $locale) {
            $path = $this->urls->url($resourceKey, $id, $locale);
            if ($path !== null) {
                $alternates[$locale] = $this->absolute($path);
            }
        }

        return [
            'url' => $alternates[$this->locale()] ?? null,
            'alternates' => \count($alternates) > 1 ? $alternates : [],
        ];
    }

    public function categorySearch(string $id): SearchAppearance
    {
        return $this->categories->get($id)?->searchAppearanceIn($this->locale()) ?? SearchAppearance::none();
    }

    /**
     * Escaped for a script element, so no text can close it.
     *
     * @param array<string, mixed> $offer fields other slices add to the offer, such as its price
     * @param array<string, mixed> $facts and to the product, such as its rating
     */
    public function productJsonLd(ProductView $product, ?string $url, ?string $image, array $offer = [], array $facts = []): Markup
    {
        $data = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name(),
            'sku' => $product->sku(),
            'description' => $product->seoDescription(),
            'image' => $image === null ? null : [$this->absolute($image)],
            'url' => $url,
            'brand' => self::brand($product),
            'gtin' => $product->withRole(AttributeRole::Barcode)->text,
            'offers' => $offer + [
                '@type' => 'Offer',
                'availability' => $product->isAvailable() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            ],
        ] + $facts, static fn (mixed $value): bool => $value !== null && $value !== '');
        $json = json_encode($data, \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_HEX_APOS | \JSON_HEX_QUOT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);

        return new Markup('<script type="application/ld+json">' . $json . '</script>', 'UTF-8');
    }

    /**
     * @return array<string, string>|null
     */
    private static function brand(ProductView $product): ?array
    {
        $brand = $product->withRole(AttributeRole::Brand)->text;

        return $brand === '' ? null : [
            '@type' => 'Brand',
            'name' => $brand,
        ];
    }

    private function absolute(string $path): string
    {
        $request = $this->requestStack->getCurrentRequest();

        return str_starts_with($path, '/') && $request !== null ? $request->getSchemeAndHttpHost() . $path : $path;
    }

    private function locale(): string
    {
        return $this->requestStack->getCurrentRequest()?->getLocale() ?? $this->locales->all()[0];
    }
}

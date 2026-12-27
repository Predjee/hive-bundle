<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Twig;

use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;
use Yiggle\Hive\Catalog\Application\Website\ListPages;

/**
 * What the catalogue's pages draw beyond a product's own data: a card's picture and the category a
 * product page leads back to.
 *
 * @internal
 */
final class CatalogPageExtension extends AbstractExtension
{
    public function __construct(
        private readonly CatalogImagesInterface $images,
        private readonly CatalogUrlsInterface $urls,
        private readonly CatalogPageRecords $records,
        private readonly ListPages $pages,
        private readonly RequestStack $requestStack,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_product_thumbnail', $this->thumbnail(...)),
            new TwigFunction('hive_catalog_pages', $this->pages->count(...)),
            new TwigFunction('hive_product_category', $this->category(...)),
        ];
    }

    public function thumbnail(ProductView $product): ?string
    {
        $id = $product->imageIds()[0] ?? null;

        return $id === null ? null : $this->images->picture($id, $this->locale());
    }

    /**
     * @return array{name: string, url: string}|null the first category the product is in that has a page
     */
    public function category(string $productId): ?array
    {
        foreach ($this->records->categoriesOf($productId, $this->locale()) as $id => $name) {
            $url = $this->urls->url(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $id, $this->locale());
            if ($url !== null) {
                return [
                    'name' => $name,
                    'url' => $url,
                ];
            }
        }

        return null;
    }

    private function locale(): string
    {
        return $this->requestStack->getCurrentRequest()?->getLocale() ?? 'en';
    }
}

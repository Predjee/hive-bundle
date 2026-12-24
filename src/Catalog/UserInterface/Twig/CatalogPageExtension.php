<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Twig;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogStylesheet;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;
use Yiggle\Hive\Catalog\UserInterface\Controller\Website\CatalogStylesheetController;

/**
 * What the catalogue's pages draw beyond a product's own data: the house style, a card's picture and the category a
 * product page leads back to.
 *
 * @internal
 */
final class CatalogPageExtension extends AbstractExtension
{
    public function __construct(
        private readonly CatalogStylesheet $stylesheet,
        private readonly UrlGeneratorInterface $routes,
        private readonly CatalogImagesInterface $images,
        private readonly CatalogUrlsInterface $urls,
        private readonly CatalogPageRecords $records,
        private readonly RequestStack $requestStack,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_catalog_brand', $this->brand(...)),
            new TwigFunction('hive_product_thumbnail', $this->thumbnail(...)),
            new TwigFunction('hive_product_category', $this->category(...)),
        ];
    }

    /**
     * @return array{scope: string, url: ?string} the stylesheet's address, null when the house style changes nothing
     */
    public function brand(): array
    {
        $brand = $this->stylesheet->current();
        try {
            $url = $brand === null ? null : $this->routes->generate(CatalogStylesheetController::ROUTE, [
                CatalogStylesheetController::VERSION => $brand['version'],
            ]);
        } catch (RouteNotFoundException) {
            // A host without the catalogue's website routes keeps the default look.
            $url = null;
        }

        return [
            'scope' => CatalogStylesheet::SCOPE,
            'url' => $url,
        ];
    }

    public function thumbnail(ProductView $product): ?string
    {
        $id = $product->imageIds()[0] ?? null;

        return $id === null ? null : $this->images->thumbnail($id, $this->locale());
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

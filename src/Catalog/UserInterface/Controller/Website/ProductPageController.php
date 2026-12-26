<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\View\LinkedProductsInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;

/**
 * A product's page, reached through its Sulu route; an inactive product, or one incomplete in the page's language, is
 * not found. `?variant=<id>` opens one of its shown variants.
 *
 * @internal
 */
final class ProductPageController extends AbstractController
{
    public const string TEMPLATE = '@YiggleHive/catalog/product.html.twig';

    /**
     * Of one property; more is a category.
     */
    private const int LINKED = 12;

    public function __construct(
        private readonly ProductViewProviderInterface $views,
        private readonly CacheReferences $references,
        private readonly CatalogImagesInterface $images,
        private readonly LinkedProductsInterface $links,
    ) {
    }

    public function __invoke(string $productId, Request $request): Response
    {
        $product = $this->views->product($productId, $request->getLocale());
        if (! $product instanceof ProductView || ! $product->isShown()) {
            throw new NotFoundHttpException();
        }
        $variantId = $request->query->getString('variant');
        $variant = $variantId === '' ? null : array_find($product->shownVariants(), static fn (ProductView $one): bool => $one->identity->variantId === $variantId);
        $this->references->add(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $productId);

        $shown = $variant ?? $product;

        return $this->render(self::TEMPLATE, [
            'product' => $product,
            'variant' => $variant,
            'chosen' => $variant === null ? $request->query->all('choose') : [],
            'linked' => $this->linked($shown, $request->getLocale()),
            'images' => $this->images->resolve($shown->imageIds() ?: $product->imageIds(), $request->getLocale()),
        ]);
    }

    /**
     * The page shows their names and prices too, so it is made again when one of them changes.
     *
     * @return array<string, array<string, ProductView>> by the label of the property
     */
    private function linked(ProductView $shown, string $locale): array
    {
        $linked = array_filter(array_map(fn (array $links): array => $this->links->of($links, $locale, self::LINKED), $shown->links()));
        foreach ($linked as $products) {
            array_walk($products, fn (ProductView $product) => $this->references->add(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $product->id()));
        }

        return $linked;
    }
}

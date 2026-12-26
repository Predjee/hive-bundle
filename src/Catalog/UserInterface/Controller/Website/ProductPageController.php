<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Fit\Fitting;
use Yiggle\Hive\Catalog\Application\Fit\FitView;
use Yiggle\Hive\Catalog\Application\Fit\ProductFits;
use Yiggle\Hive\Catalog\Application\View\LinkedSections;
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

    public function __construct(
        private readonly ProductViewProviderInterface $views,
        private readonly CacheReferences $references,
        private readonly CatalogImagesInterface $images,
        private readonly LinkedSections $links,
        private readonly ProductFits $fits,
        private readonly Fitting $fitting,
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

        $fits = $this->fits->of($product);
        $fitting = $this->fitting->to($product);
        $linked = $this->links->of($shown, array_map(static fn (FitView $fit): string => $fit->code, $fits));
        array_map($this->refer(...), [...array_column($fitting, 'products'), ...array_values($linked)]);

        return $this->render(self::TEMPLATE, [
            'product' => $product,
            'variant' => $variant,
            'chosen' => $variant === null ? $request->query->all('choose') : [],
            'linked' => $linked,
            'fits' => $fits,
            'fitting' => $fitting,
            'images' => $this->images->resolve($shown->imageIds() ?: $product->imageIds(), $request->getLocale()),
        ]);
    }

    /**
     * The page shows their names and prices too, so it is made again when one of them changes.
     *
     * @param array<string, ProductView> $products
     */
    private function refer(array $products): void
    {
        array_walk($products, fn (ProductView $product) => $this->references->add(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $product->id()));
    }
}

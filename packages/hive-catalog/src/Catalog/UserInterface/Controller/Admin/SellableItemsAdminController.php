<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListQueryInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shared\UserInterface\Admin\ContentLocale;

/**
 * What is sold, a product or each of its variants, for a field that chooses some: found by a search, or by the article numbers it holds.
 *
 * @internal
 */
#[AsController]
final readonly class SellableItemsAdminController
{
    private const int MOST = 10;

    public function __construct(
        private ProductListQueryInterface $list,
        private ProductRepositoryInterface $products,
        private ProductViewsInterface $views,
    ) {
    }

    #[Route('/admin/api/hive/catalog/items', name: 'hive_catalog_items', methods: ['GET'])]
    #[RequiresPermission(CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $search = trim($request->query->getString('search'));
        $skus = array_values(array_filter(explode("\n", $request->query->getString('skus'))));

        return new JsonResponse([
            'items' => $search === '' ? $this->named($skus, $locale) : $this->found($search, $locale),
        ]);
    }

    /**
     * @return list<array{sku: string, label: string}>
     */
    private function found(string $search, string $locale): array
    {
        $ids = array_column($this->list->page($locale, 1, self::MOST, $search, new ProductListFilter())['items'], 'id');
        $rows = [];
        foreach ($ids === [] ? [] : $this->views->ofProducts($ids, $locale) as $product) {
            array_push($rows, ...array_filter(array_map(static fn (ProductView $item): ?array => self::row($product, $item), $product->identity->axes === [] ? [$product] : $product->variants)));
        }

        return $rows;
    }

    /**
     * @param list<string> $skus
     *
     * @return list<array{sku: string, label: string}>
     */
    private function named(array $skus, string $locale): array
    {
        $items = $skus === [] ? [] : $this->products->itemsBySku($skus);
        $products = $items === [] ? [] : $this->views->ofProducts(array_values(array_unique(array_column($items, 'productId'))), $locale);
        $rows = [];
        foreach ($items as ['itemId' => $itemId, 'productId' => $productId]) {
            $product = $products[$productId] ?? null;
            $rows[] = $product === null ? null : self::row($product, array_find($product->variants, static fn (ProductView $variant): bool => $variant->itemId() === $itemId) ?? $product);
        }

        return array_values(array_filter($rows));
    }

    /**
     * @return array{sku: string, label: string}|null
     */
    private static function row(ProductView $product, ProductView $item): ?array
    {
        return $item->sku() === null ? null : [
            'sku' => $item->sku(),
            'label' => Joined::with(' · ', [$product->name(), $item->isVariant() ? $item->variantLabel() : '']),
        ];
    }
}

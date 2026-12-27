<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilterOptions;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\ContentLocale;

/**
 * What the product workspace's filter offers, in the order the panel shows it: product type, category, then every
 * filterable property with choices. Each group's key is the filter it sets; a group without options is left out.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class ProductFiltersAdminController
{
    private const string LABEL = 'yiggle_hive.catalog.product.';

    public function __construct(
        private ProductListFilterOptions $options,
        private TranslatorInterface $translator,
    ) {
    }

    #[Route('/admin/api/hive/catalog/product-filters', name: 'hive_catalog_product_filters', methods: ['GET'])]
    public function __invoke(Request $request): JsonResponse
    {
        $locale = ContentLocale::of($request);
        $groups = [
            [
                'key' => ProductListFilter::PRODUCT_TYPE,
                'label' => $this->translator->trans(self::LABEL . 'product_type', [], 'admin', $request->getLocale()),
                'options' => $this->options->productTypes($locale),
            ],
            [
                'key' => ProductListFilter::CATEGORY,
                'label' => $this->translator->trans(self::LABEL . 'category', [], 'admin', $request->getLocale()),
                'options' => $this->options->categories($locale),
            ],
            ...$this->options->properties($locale),
        ];

        return new JsonResponse(array_values(array_map(
            static fn (array $group): array => [
                'key' => $group['key'],
                'label' => $group['label'],
                'options' => array_map(static fn (string $id, string $label): array => [
                    'value' => $id,
                    'label' => $label,
                ], array_map(strval(...), array_keys($group['options'])), array_values($group['options'])),
            ],
            array_filter($groups, static fn (array $group): bool => $group['options'] !== []),
        )));
    }
}

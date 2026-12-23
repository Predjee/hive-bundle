<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;

return static function (ContainerBuilder $builder): void {
    // Mapped even while the catalogue is off, so switching it does not make schema tools drop the tables that the
    // bundle migrations create.
    $builder->prependExtensionConfig('doctrine', [
        'orm' => [
            'mappings' => [
                'YiggleHiveBundleCatalog' => [
                    'is_bundle' => false,
                    'type' => 'attribute',
                    'dir' => \dirname(__DIR__, 2) . '/src/Catalog/Domain/Model',
                    'prefix' => 'Yiggle\Hive\Catalog\Domain\Model',
                ],
            ],
        ],
    ]);

    if (! $builder->hasExtension('sulu_admin')) {
        return;
    }

    $resources = [];
    foreach ([
        CatalogAdminKeys::RESOURCE_KEY_TABS => 'hive_catalog_tabs',
        CatalogAdminKeys::RESOURCE_KEY_PROPERTIES => 'hive_catalog_properties',
        CatalogAdminKeys::RESOURCE_KEY_PRODUCT_TYPES => 'hive_catalog_product_types',
        CatalogAdminKeys::RESOURCE_KEY_PRODUCTS => 'hive_catalog_products',
        CatalogAdminKeys::RESOURCE_KEY_CATEGORIES => 'hive_catalog_categories',
    ] as $resourceKey => $route) {
        $resources[$resourceKey] = [
            'routes' => [
                'list' => $route . '_list',
                'detail' => $route . '_detail',
            ],
        ];
    }
    $builder->prependExtensionConfig('sulu_admin', [
        'resources' => $resources,
        'field_type_options' => [
            'selection' => [
                CatalogAdminKeys::PRODUCT_SELECTION => [
                    'default_type' => 'list_overlay',
                    'resource_key' => CatalogAdminKeys::RESOURCE_KEY_PRODUCTS,
                    'types' => [
                        'list_overlay' => [
                            'adapter' => 'table',
                            'list_key' => CatalogAdminKeys::RESOURCE_KEY_PRODUCTS,
                            'display_properties' => ['name'],
                            'icon' => 'su-tag',
                            'label' => 'yiggle_hive.catalog.product.linked_products',
                            'overlay_title' => 'yiggle_hive.catalog.product.choose_products',
                        ],
                    ],
                ],
                CatalogAdminKeys::CATEGORY_SELECTION => [
                    'default_type' => 'list_overlay',
                    'resource_key' => CatalogAdminKeys::RESOURCE_KEY_CATEGORIES,
                    'types' => [
                        'list_overlay' => [
                            'adapter' => 'tree_table',
                            'list_key' => CatalogAdminKeys::RESOURCE_KEY_CATEGORIES,
                            'display_properties' => ['name'],
                            'icon' => 'su-folder',
                            'label' => 'yiggle_hive.catalog.category.categories',
                            'overlay_title' => 'yiggle_hive.catalog.category.choose',
                        ],
                    ],
                ],
            ],
        ],
    ]);
};

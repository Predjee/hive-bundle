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
    ]);
};

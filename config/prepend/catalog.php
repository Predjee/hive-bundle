<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;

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
};

<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Returns\Application\Admin\ReturnsAdminKeys;

return static function (ContainerBuilder $builder): void {
    $builder->prependExtensionConfig('doctrine', [
        'orm' => [
            'mappings' => [
                'YiggleHiveBundleReturns' => [
                    'is_bundle' => false,
                    'type' => 'attribute',
                    'dir' => \dirname(__DIR__, 2) . '/src/Returns/Domain/Model',
                    'prefix' => 'Yiggle\Hive\Returns\Domain\Model',
                ],
            ],
        ],
    ]);

    if (! $builder->hasExtension('sulu_admin')) {
        return;
    }
    $builder->prependExtensionConfig('sulu_admin', [
        'resources' => [
            ReturnsAdminKeys::RESOURCE_KEY => [
                'routes' => [
                    'list' => 'hive_returns_list',
                ],
            ],
            ReturnsAdminKeys::RESOURCE_KEY_SETTINGS => [
                'routes' => [
                    'detail' => 'hive_return_settings_detail',
                ],
            ],
        ],
    ]);
};

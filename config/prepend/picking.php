<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;

return static function (ContainerBuilder $builder): void {
    $builder->prependExtensionConfig('doctrine', [
        'orm' => [
            'mappings' => [
                'YiggleHiveBundlePicking' => [
                    'is_bundle' => false,
                    'type' => 'attribute',
                    'dir' => \dirname(__DIR__, 2) . '/src/Picking/Domain/Model',
                    'prefix' => 'Yiggle\Hive\Picking\Domain\Model',
                ],
            ],
        ],
    ]);
};

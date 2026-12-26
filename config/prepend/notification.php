<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\Admin\UnconfirmedAdmin;

return static function (ContainerBuilder $builder): void {
    $builder->prependExtensionConfig('sulu_admin', [
        'resources' => [
            UnconfirmedAdmin::RESOURCE_KEY => [
                'routes' => [
                    'list' => 'hive_processing_unconfirmed',
                ],
            ],
        ],
    ]);

    $builder->prependExtensionConfig('doctrine', [
        'orm' => [
            'mappings' => [
                'YiggleHiveBundleNotification' => [
                    'is_bundle' => false,
                    'type' => 'attribute',
                    'dir' => \dirname(__DIR__, 2) . '/src/Notification/Domain/Model',
                    'prefix' => 'Yiggle\Hive\Notification\Domain\Model',
                ],
            ],
        ],
    ]);
};

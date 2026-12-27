<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;

return static function (ContainerBuilder $builder): void {
    $builder->prependExtensionConfig('doctrine', [
        'orm' => [
            'mappings' => [
                'YiggleHiveBundlePayment' => [
                    'is_bundle' => false,
                    'type' => 'attribute',
                    'dir' => \dirname(__DIR__, 2) . '/src/Payment/Domain/Model',
                    'prefix' => 'Yiggle\Hive\Payment\Domain\Model',
                ],
            ],
        ],
    ]);
};

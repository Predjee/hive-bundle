<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;

return static function (ContainerBuilder $builder): void {
    // Mapped even while the account is off, so switching it does not make schema tools drop the table that the bundle
    // migrations create.
    $builder->prependExtensionConfig('doctrine', [
        'orm' => [
            'mappings' => [
                'YiggleHiveBundleAccount' => [
                    'is_bundle' => false,
                    'type' => 'attribute',
                    'dir' => \dirname(__DIR__, 2) . '/src/Account/Domain/Model',
                    'prefix' => 'Yiggle\Hive\Account\Domain\Model',
                ],
            ],
        ],
    ]);
};

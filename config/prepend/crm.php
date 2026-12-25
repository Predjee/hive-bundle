<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;

return static function (ContainerBuilder $builder): void {
    // Mapped even while the CRM is off, so switching it does not make schema tools drop the table that the bundle
    // migrations create.
    $builder->prependExtensionConfig('doctrine', [
        'orm' => [
            'mappings' => [
                'YiggleHiveBundleCrm' => [
                    'is_bundle' => false,
                    'type' => 'attribute',
                    'dir' => \dirname(__DIR__, 2) . '/src/Crm/Domain/Model',
                    'prefix' => 'Yiggle\Hive\Crm\Domain\Model',
                ],
            ],
        ],
    ]);
};

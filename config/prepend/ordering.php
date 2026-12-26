<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLine;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;

return static function (ContainerBuilder $builder): void {
    // Mapped even while commerce is off, so switching it does not make schema tools drop the tables that the bundle
    // migrations create.
    $builder->prependExtensionConfig('doctrine', [
        'orm' => [
            // Other parts of the bundle, and yours, relate to the interface.
            'resolve_target_entities' => [
                OrderInterface::class => Order::class,
                OrderLineInterface::class => OrderLine::class,
            ],
            'mappings' => [
                'YiggleHiveBundleOrdering' => [
                    'is_bundle' => false,
                    'type' => 'attribute',
                    'dir' => \dirname(__DIR__, 2) . '/src/Ordering/Domain/Model',
                    'prefix' => 'Yiggle\Hive\Ordering\Domain\Model',
                ],
            ],
        ],
    ]);

    if (! $builder->hasExtension('sulu_admin')) {
        return;
    }

    $builder->prependExtensionConfig('sulu_admin', [
        'resources' => [
            OrderingAdminKeys::RESOURCE_KEY_SHOP_SETTINGS => [
                'routes' => [
                    'detail' => 'hive_shop_settings_detail',
                ],
            ],
        ],
    ]);
};

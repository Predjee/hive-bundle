<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;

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

    if (! $builder->hasExtension('sulu_admin')) {
        return;
    }
    $builder->prependExtensionConfig('sulu_admin', [
        'resources' => [
            CrmAdminKeys::RESOURCE_KEY_GROUPS => [
                'routes' => [
                    'list' => 'hive_contact_groups_list',
                    'detail' => 'hive_contact_groups_detail',
                ],
            ],
            CrmAdminKeys::RESOURCE_KEY_FOLLOW_UPS => [
                'routes' => [
                    'list' => 'hive_contact_follow_ups',
                ],
            ],
            CrmAdminKeys::RESOURCE_KEY_GROUP_PEOPLE => [
                'routes' => [
                    'list' => 'hive_contact_group_people_list',
                ],
            ],
        ],
    ]);
};

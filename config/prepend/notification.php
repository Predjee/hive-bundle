<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Notification\Infrastructure\Mail\Check\MailerCheck;
use Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\Admin\UnconfirmedAdmin;

return static function (ContainerBuilder $builder): void {
    // What the sender defaults to without YIGGLE_HIVE_DEFAULT_FROM_EMAIL / _NAME; the setup check warns about the address. Here, as the
    // options have these defaults while forms are off too.
    $builder->setParameter('yiggle_hive.notifiers.email.fallback_from_email', MailerCheck::PLACEHOLDER_SENDER);
    $builder->setParameter('yiggle_hive.notifiers.email.fallback_from_name', 'Yiggle Hive');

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

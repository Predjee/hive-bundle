<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Processing\Application\Admin\ProcessingActivityLogInterface;
use Yiggle\Hive\Processing\Application\Queue\MessageQueueInterface;
use Yiggle\Hive\Processing\Application\Queue\WorkerHeartbeatInterface;
use Yiggle\Hive\Processing\Infrastructure\Messenger\MessageQueueInspector;
use Yiggle\Hive\Processing\Infrastructure\Messenger\WorkerHeartbeat;
use Yiggle\Hive\Processing\Infrastructure\Sulu\Activity\SuluProcessingActivityLog;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;

/*
 * Processing context: background queue monitoring and the processing dashboard.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /** @var array{enable_sulu: bool, processing: array{queue_transport: string, failure_transport: string}} $config */
    $config = $builder->getParameter('yiggle_hive.config');
    $builder->setParameter('yiggle_hive.processing.queue_transport', $config['processing']['queue_transport']);
    $builder->setParameter('yiggle_hive.processing.failure_transport', $config['processing']['failure_transport']);

    ModuleRoutes::add($builder, admin: [\dirname(__DIR__, 2) . '/src/Processing/UserInterface/Controller/Admin/']);

    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('Yiggle\\Hive\\Processing\\', '../../src/Processing/')
        ->exclude([
            __DIR__ . '/../../src/Processing/Infrastructure/Sulu/',
            __DIR__ . '/../../src/Processing/UserInterface/Controller/Admin/',
        ]);

    $services->alias(MessageQueueInterface::class, MessageQueueInspector::class);
    $services->alias(WorkerHeartbeatInterface::class, WorkerHeartbeat::class);

    if ($config['enable_sulu']) {
        $services->load(
            'Yiggle\\Hive\\Processing\\UserInterface\\Controller\\Admin\\',
            '../../src/Processing/UserInterface/Controller/Admin/'
        );
        $services->load('Yiggle\\Hive\\Processing\\Infrastructure\\Sulu\\', '../../src/Processing/Infrastructure/Sulu/');
        $services->alias(ProcessingActivityLogInterface::class, SuluProcessingActivityLog::class);
    }
};

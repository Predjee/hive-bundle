<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Ordering\Application\Order\OrdersOfSubmissionsInterface;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;
use Yiggle\Hive\Ticket\Application\Message\MakeTicketsOfForm;
use Yiggle\Hive\Ticket\Infrastructure\Sulu\Settings\TicketQuestionValuesProvider;

/*
 * Ticket context: who may come in, and who did.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /** @var array{enable_sulu: bool} $config */
    $config = $builder->getParameter('yiggle_hive.config');
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();
    $services->load('Yiggle\\Hive\\Ticket\\', '../../src/Ticket/')
        ->exclude([
            __DIR__ . '/../../src/Ticket/Domain/',
            __DIR__ . '/../../src/Ticket/Application/Admin/',
            __DIR__ . '/../../src/Ticket/Application/Message/',
            __DIR__ . '/../../src/Ticket/Application/Door/DoorAnswer.php',
            __DIR__ . '/../../src/Ticket/Application/TicketNotFound.php',
            __DIR__ . '/../../src/Ticket/Infrastructure/{Commerce,Sulu}/',
            // Who stands at the door is a user of the admin.
            ...($config['enable_sulu'] ? [] : [__DIR__ . '/../../src/Ticket/UserInterface/Controller/Admin/']),
        ]);
    $services->load('Yiggle\\Hive\\Ticket\\Domain\\Repository\\', '../../src/Ticket/Domain/Repository/');
    if ($builder->has(OrdersOfSubmissionsInterface::class)) {
        $services->load('Yiggle\\Hive\\Ticket\\Infrastructure\\Commerce\\', '../../src/Ticket/Infrastructure/Commerce/');
    }
    SetupCheckParameters::addQueuedMessages($builder, MakeTicketsOfForm::class);
    ModuleRoutes::add($builder, website: [\dirname(__DIR__, 2) . '/src/Ticket/UserInterface/Controller/Website/'], admin: [\dirname(__DIR__, 2) . '/src/Ticket/UserInterface/Controller/Admin/']);

    if ($config['enable_sulu']) {
        $services->load('Yiggle\\Hive\\Ticket\\Application\\Admin\\MessageHandler\\', '../../src/Ticket/Application/Admin/MessageHandler/');
        $services->load('Yiggle\\Hive\\Ticket\\Infrastructure\\Sulu\\', '../../src/Ticket/Infrastructure/Sulu/');
        $services->get(TicketQuestionValuesProvider::class)->public();
    }
};

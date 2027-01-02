<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/*
 * The admin of the tickets, which a project without Sulu does not have; the test kernels run without enable_sulu.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();
    $services->load('Yiggle\\Hive\\Ticket\\Application\\Admin\\MessageHandler\\', '../../modules/tickets/src/Ticket/Application/Admin/MessageHandler/');
    $services->set(\Yiggle\Hive\Ticket\Application\Admin\GateView::class);
    $services->set(\Yiggle\Hive\Ticket\Application\Admin\MachinesView::class);
    $services->set(\Yiggle\Hive\Ticket\Application\Admin\NewsView::class);
    $services->set(\Yiggle\Hive\Ticket\Application\Admin\OccasionEditor::class);
    $services->set(\Yiggle\Hive\Ticket\Application\Admin\OccasionView::class);
    $services->set(\Yiggle\Hive\Ticket\Application\Admin\PlanEditor::class);
    $services->set(\Yiggle\Hive\Ticket\Application\Admin\PlanView::class);
    $services->set(\Yiggle\Hive\Ticket\Application\Admin\SalesView::class);
    $services->set(\Yiggle\Hive\Ticket\Application\Admin\TimeEditor::class);
    $services->load('Yiggle\\Hive\\Ticket\\Infrastructure\\Sulu\\', '../../modules/tickets/src/Ticket/Infrastructure/Sulu/{Inbox,Security,Settings}/')->public();
    $services->alias(\Yiggle\Hive\Ticket\Application\Admin\NewsRightsInterface::class, \Yiggle\Hive\Ticket\Infrastructure\Sulu\Security\NewsRights::class);
    $services->load('Yiggle\\Hive\\Ticket\\UserInterface\\Controller\\Door\\', '../../modules/tickets/src/Ticket/UserInterface/Controller/Door/');
    $services->load('Yiggle\\Hive\\Ticket\\UserInterface\\Controller\\Admin\\', '../../modules/tickets/src/Ticket/UserInterface/Controller/Admin/');
    $services->set(\Yiggle\Hive\Ticket\UserInterface\Door\MachinesAtDoors::class);
    $services->set(\Yiggle\Hive\Tests\Support\Ticket\FakeGates::class)->public();
};

<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Yiggle\Hive\Ordering\Application\Order\OrdersOfSubmissionsInterface;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;
use Yiggle\Hive\Shop\Application\Cart\CurrentCartInterface;
use Yiggle\Hive\Ticket\Application\Admin\GateView;
use Yiggle\Hive\Ticket\Application\Admin\MachinesView;
use Yiggle\Hive\Ticket\Application\Admin\NewsRightsInterface;
use Yiggle\Hive\Ticket\Application\Admin\NewsView;
use Yiggle\Hive\Ticket\Application\Admin\OccasionEditor;
use Yiggle\Hive\Ticket\Application\Admin\OccasionView;
use Yiggle\Hive\Ticket\Application\Admin\PlanEditor;
use Yiggle\Hive\Ticket\Application\Admin\PlanView;
use Yiggle\Hive\Ticket\Application\Admin\SalesView;
use Yiggle\Hive\Ticket\Application\Admin\TicketProductsInterface;
use Yiggle\Hive\Ticket\Application\Admin\TimeEditor;
use Yiggle\Hive\Ticket\Application\Message\MakeTicketsOfForm;
use Yiggle\Hive\Ticket\Application\Message\TellTicketHolders;
use Yiggle\Hive\Ticket\Application\News\MoneyOfTicketsInterface;
use Yiggle\Hive\Ticket\Infrastructure\Commerce\MoneyOfTickets;
use Yiggle\Hive\Ticket\Infrastructure\Shop\TicketProducts;
use Yiggle\Hive\Ticket\Infrastructure\Sulu\Security\NewsRights;
use Yiggle\Hive\Ticket\Infrastructure\Sulu\Settings\TicketKindValuesProvider;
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
            __DIR__ . '/../../src/Ticket/Infrastructure/{Commerce,Scheduler,Shop,Sulu}/',
            // Doors are made in the admin, and what they do goes over its bus.
            ...($config['enable_sulu'] ? [] : [__DIR__ . '/../../src/Ticket/UserInterface/Controller/{Admin,Door}/', __DIR__ . '/../../src/Ticket/UserInterface/Door/MachinesAtDoors.php']),
        ]);
    $services->load('Yiggle\\Hive\\Ticket\\Domain\\Repository\\', '../../src/Ticket/Domain/Repository/');
    if (interface_exists(ScheduleProviderInterface::class)) {
        $services->load('Yiggle\\Hive\\Ticket\\Infrastructure\\Scheduler\\', '../../src/Ticket/Infrastructure/Scheduler/');
    }
    if ($builder->has(OrdersOfSubmissionsInterface::class)) {
        $services->load('Yiggle\\Hive\\Ticket\\Infrastructure\\Commerce\\', '../../src/Ticket/Infrastructure/Commerce/');
        $services->alias(MoneyOfTicketsInterface::class, MoneyOfTickets::class);
    }
    if ($builder->has(CurrentCartInterface::class)) {
        $services->load('Yiggle\\Hive\\Ticket\\Infrastructure\\Shop\\', '../../src/Ticket/Infrastructure/Shop/');
        $services->alias(TicketProductsInterface::class, TicketProducts::class);
    }
    SetupCheckParameters::addQueuedMessages($builder, MakeTicketsOfForm::class, TellTicketHolders::class);
    ModuleRoutes::add($builder, website: [\dirname(__DIR__, 2) . '/src/Ticket/UserInterface/Controller/Website/', \dirname(__DIR__, 2) . '/src/Ticket/UserInterface/Controller/Door/'], admin: [\dirname(__DIR__, 2) . '/src/Ticket/UserInterface/Controller/Admin/']);

    if ($config['enable_sulu']) {
        $services->load('Yiggle\\Hive\\Ticket\\Application\\Admin\\MessageHandler\\', '../../src/Ticket/Application/Admin/MessageHandler/');
        $services->load('Yiggle\\Hive\\Ticket\\Infrastructure\\Sulu\\', '../../src/Ticket/Infrastructure/Sulu/');
        foreach ([GateView::class, MachinesView::class, NewsView::class, OccasionEditor::class, OccasionView::class, PlanEditor::class, PlanView::class, SalesView::class, TimeEditor::class] as $service) {
            $services->set($service);
        }
        $services->alias(NewsRightsInterface::class, NewsRights::class);
        $services->get(TicketKindValuesProvider::class)->public();
        $services->get(TicketQuestionValuesProvider::class)->public();
    }
};

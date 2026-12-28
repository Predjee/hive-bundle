<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Crm\Application\Linking\Message\LinkContact;
use Yiggle\Hive\Crm\Application\Linking\Message\RelinkContact;
use Yiggle\Hive\Crm\Application\Merging\MergedContacts;
use Yiggle\Hive\Crm\Application\Organisations\NoOrganisations;
use Yiggle\Hive\Crm\Application\Organisations\OrganisationsInterface;
use Yiggle\Hive\Crm\Application\People\LabelledPeopleInterface;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\PersonDetailsInterface;
use Yiggle\Hive\Crm\Application\People\SamePersonInterface;
use Yiggle\Hive\Crm\Infrastructure\Sulu\SuluLabelledPeople;
use Yiggle\Hive\Crm\Infrastructure\Sulu\SuluOrganisations;
use Yiggle\Hive\Crm\Infrastructure\Sulu\SuluPeople;
use Yiggle\Hive\Crm\Infrastructure\Sulu\SuluPersonDetails;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;

/*
 * Crm context: who sent what.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /** @var array{enable_sulu: bool, crm: array{enabled: bool}} $config */
    $config = $builder->getParameter('yiggle_hive.config');
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();
    $services->load('Yiggle\\Hive\\Crm\\', '../../src/Crm/')
        ->exclude([
            __DIR__ . '/../../src/Crm/Domain/',
            __DIR__ . '/../../src/Crm/Application/Admin/Message/',
            __DIR__ . '/../../src/Crm/Application/Admin/MessageHandler/',
            __DIR__ . '/../../src/Crm/Application/Linking/Message/',
            __DIR__ . '/../../src/Crm/Application/People/',
            __DIR__ . '/../../src/Crm/Infrastructure/Sulu/',
            ...($config['enable_sulu'] ? [] : [__DIR__ . '/../../src/Crm/UserInterface/Controller/Admin/']),
        ]);
    $services->load('Yiggle\\Hive\\Crm\\Domain\\Repository\\', '../../src/Crm/Domain/Repository/');
    $services->alias(SamePersonInterface::class, MergedContacts::class);
    $services->alias(OrganisationsInterface::class, NoOrganisations::class);
    SetupCheckParameters::addQueuedMessages($builder, LinkContact::class, RelinkContact::class);
    ModuleRoutes::add($builder, website: [\dirname(__DIR__, 2) . '/src/Crm/UserInterface/Controller/Website/'], admin: [\dirname(__DIR__, 2) . '/src/Crm/UserInterface/Controller/Admin/']);

    if ($config['enable_sulu']) {
        // Admin writes are messages on Sulu's bus, which only exists with Sulu.
        $services->load('Yiggle\\Hive\\Crm\\Application\\Admin\\MessageHandler\\', '../../src/Crm/Application/Admin/MessageHandler/');
        $services->load('Yiggle\\Hive\\Crm\\Infrastructure\\Sulu\\', '../../src/Crm/Infrastructure/Sulu/');
        $services->alias(PeopleInterface::class, SuluPeople::class);
        $services->alias(PersonDetailsInterface::class, SuluPersonDetails::class);
        $services->alias(LabelledPeopleInterface::class, SuluLabelledPeople::class);
        $services->alias(OrganisationsInterface::class, SuluOrganisations::class);
    }
};

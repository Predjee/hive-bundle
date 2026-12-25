<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Crm\Application\Linking\Message\LinkContact;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Domain\Repository\ContactLinkRepositoryInterface;
use Yiggle\Hive\Crm\Infrastructure\Doctrine\DoctrineContactLinkRepository;
use Yiggle\Hive\Crm\Infrastructure\Sulu\SuluPeople;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;

/*
 * Crm context: who sent what. Registers nothing while yiggle_hive.crm.enabled is false.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /** @var array{enable_sulu: bool, crm: array{enabled: bool}} $config */
    $config = $builder->getParameter('yiggle_hive.config');
    $builder->setParameter('yiggle_hive.crm.enabled', $config['crm']['enabled']);
    if (! $config['crm']['enabled']) {
        return;
    }

    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();
    $services->load('Yiggle\\Hive\\Crm\\', '../../src/Crm/')
        ->exclude([
            __DIR__ . '/../../src/Crm/Domain/',
            __DIR__ . '/../../src/Crm/Application/Linking/Message/',
            __DIR__ . '/../../src/Crm/Application/People/',
            __DIR__ . '/../../src/Crm/Infrastructure/Sulu/',
        ]);
    $services->alias(ContactLinkRepositoryInterface::class, DoctrineContactLinkRepository::class);
    SetupCheckParameters::addQueuedMessages($builder, LinkContact::class);
    ModuleRoutes::add($builder, admin: ['@YiggleHiveBundle/src/Crm/UserInterface/Controller/Admin/']);

    if ($config['enable_sulu']) {
        $services->load('Yiggle\\Hive\\Crm\\Infrastructure\\Sulu\\', '../../src/Crm/Infrastructure/Sulu/');
        $services->alias(PeopleInterface::class, SuluPeople::class);
    }
};

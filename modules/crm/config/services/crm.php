<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Crm\Application\Consent\MailConsents;
use Yiggle\Hive\Crm\Application\Consent\MailConsentsInterface;
use Yiggle\Hive\Crm\Application\Consent\MailingsInterface;
use Yiggle\Hive\Crm\Application\Consent\WithdrawLinkInterface;
use Yiggle\Hive\Crm\Application\Forgetting\PersonalDataExportInterface;
use Yiggle\Hive\Crm\Application\Forgetting\PersonalDataOfContact;
use Yiggle\Hive\Crm\Application\Groups\ContactFactsInterface;
use Yiggle\Hive\Crm\Application\Groups\ContactGroups;
use Yiggle\Hive\Crm\Application\Groups\ContactGroupsInterface;
use Yiggle\Hive\Crm\Application\Linking\ContactSubmissionsInterface;
use Yiggle\Hive\Crm\Application\Linking\Message\LinkContact;
use Yiggle\Hive\Crm\Application\Merging\MergedContacts;
use Yiggle\Hive\Crm\Application\Organisations\NoOrganisations;
use Yiggle\Hive\Crm\Application\Organisations\OrganisationsInterface;
use Yiggle\Hive\Crm\Application\People\LabelledPeopleInterface;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\PersonDetailsInterface;
use Yiggle\Hive\Crm\Application\People\SamePersonInterface;
use Yiggle\Hive\Crm\Domain\Repository\ContactGroupRepositoryInterface;
use Yiggle\Hive\Crm\Domain\Repository\ContactLinkRepositoryInterface;
use Yiggle\Hive\Crm\Domain\Repository\ContactMergeRepositoryInterface;
use Yiggle\Hive\Crm\Domain\Repository\ContactNoteRepositoryInterface;
use Yiggle\Hive\Crm\Domain\Repository\ContactTracesInterface;
use Yiggle\Hive\Crm\Domain\Repository\FormsWithoutContactsInterface;
use Yiggle\Hive\Crm\Domain\Repository\MailConsentRepositoryInterface;
use Yiggle\Hive\Crm\Infrastructure\Doctrine\DoctrineContactFacts;
use Yiggle\Hive\Crm\Infrastructure\Doctrine\DoctrineContactGroupRepository;
use Yiggle\Hive\Crm\Infrastructure\Doctrine\DoctrineContactLinkRepository;
use Yiggle\Hive\Crm\Infrastructure\Doctrine\DoctrineContactMergeRepository;
use Yiggle\Hive\Crm\Infrastructure\Doctrine\DoctrineContactNoteRepository;
use Yiggle\Hive\Crm\Infrastructure\Doctrine\DoctrineContactTraces;
use Yiggle\Hive\Crm\Infrastructure\Doctrine\DoctrineFormsWithoutContacts;
use Yiggle\Hive\Crm\Infrastructure\Doctrine\DoctrineMailConsentRepository;
use Yiggle\Hive\Crm\Infrastructure\Sulu\SuluLabelledPeople;
use Yiggle\Hive\Crm\Infrastructure\Sulu\SuluOrganisations;
use Yiggle\Hive\Crm\Infrastructure\Sulu\SuluPeople;
use Yiggle\Hive\Crm\Infrastructure\Sulu\SuluPersonDetails;
use Yiggle\Hive\Crm\Infrastructure\Symfony\SignedWithdrawLink;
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
            __DIR__ . '/../../src/Crm/Application/Forgetting/Erased.php',
            __DIR__ . '/../../src/Crm/Application/Linking/Message/',
            __DIR__ . '/../../src/Crm/Application/Organisations/NewOrganisation.php',
            __DIR__ . '/../../src/Crm/Application/People/',
            __DIR__ . '/../../src/Crm/Infrastructure/Sulu/',
            ...($config['enable_sulu'] ? [] : [__DIR__ . '/../../src/Crm/UserInterface/Controller/Admin/']),
        ]);
    $services->alias(MailingsInterface::class, MailConsents::class);
    $services->alias(PersonalDataExportInterface::class, PersonalDataOfContact::class);
    $services->alias(ContactGroupsInterface::class, ContactGroups::class);
    $services->alias(ContactSubmissionsInterface::class, DoctrineContactLinkRepository::class);
    $services->alias(SamePersonInterface::class, MergedContacts::class);
    $services->alias(ContactLinkRepositoryInterface::class, DoctrineContactLinkRepository::class);
    $services->alias(ContactMergeRepositoryInterface::class, DoctrineContactMergeRepository::class);
    $services->alias(FormsWithoutContactsInterface::class, DoctrineFormsWithoutContacts::class);
    $services->alias(ContactTracesInterface::class, DoctrineContactTraces::class);
    $services->alias(ContactGroupRepositoryInterface::class, DoctrineContactGroupRepository::class);
    $services->alias(ContactFactsInterface::class, DoctrineContactFacts::class);
    $services->alias(MailConsentRepositoryInterface::class, DoctrineMailConsentRepository::class);
    $services->alias(MailConsentsInterface::class, MailConsents::class);
    $services->alias(WithdrawLinkInterface::class, SignedWithdrawLink::class);
    $services->alias(ContactNoteRepositoryInterface::class, DoctrineContactNoteRepository::class);
    $services->alias(OrganisationsInterface::class, NoOrganisations::class);
    SetupCheckParameters::addQueuedMessages($builder, LinkContact::class);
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

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Yiggle\Hive\Crm\Application\Admin\MessageHandler\ChooseContactMessageHandler;
use Yiggle\Hive\Crm\Application\Admin\MessageHandler\ContactGroupHandlers;
use Yiggle\Hive\Crm\Application\Admin\MessageHandler\EraseContactMessageHandler;
use Yiggle\Hive\Crm\Application\Admin\MessageHandler\MergeContactMessageHandler;
use Yiggle\Hive\Crm\Application\Admin\MessageHandler\WithdrawMailConsentMessageHandler;
use Yiggle\Hive\Crm\Application\Consent\MailConsentsInterface;
use Yiggle\Hive\Crm\Application\Organisations\OrganisationsInterface;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Infrastructure\Console\ForgetContactsCommand;
use Yiggle\Hive\Crm\Infrastructure\Console\LinkContactsCommand;
use Yiggle\Hive\Crm\Infrastructure\Sulu\Inbox\ContactDetailContributor;
use Yiggle\Hive\Crm\Infrastructure\Sulu\Settings\ContactsSection;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Tests\Support\Crm\InMemoryOrganisations;
use Yiggle\Hive\Tests\Support\Crm\InMemoryPeople;

/**
 * The shop with contacts, kept outside Sulu.
 */
final class CrmTestKernel extends ShopTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_crm';
    }

    #[\Override]
    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->import(\dirname(__DIR__, 2) . '/src/Crm/UserInterface/Controller/', 'attribute');
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->register(InMemoryPeople::class)->setPublic(true);
        $container->setAlias(PeopleInterface::class, InMemoryPeople::class);
        $container->register(InMemoryOrganisations::class)->setPublic(true);
        $container->setAlias(OrganisationsInterface::class, InMemoryOrganisations::class);
        $container->setAlias('test.mail_consents', MailConsentsInterface::class)->setPublic(true);
        $container->register(ContactDetailContributor::class)->setAutowired(true)->setAutoconfigured(true);
        $container->setAlias('test.contacts_section', ContactsSection::class)->setPublic(true);
        $container->register(ContactsSection::class)->setAutowired(true)->addTag(FormSettingsSectionInterface::TAG);
        foreach ([ChooseContactMessageHandler::class, MergeContactMessageHandler::class, WithdrawMailConsentMessageHandler::class, ContactGroupHandlers::class, EraseContactMessageHandler::class] as $handler) {
            $container->register($handler)->setAutowired(true)->setAutoconfigured(true);
        }
        $container->setAlias('test.forget_contacts', ForgetContactsCommand::class)->setPublic(true);
        $container->setAlias('test.link_contacts', LinkContactsCommand::class)->setPublic(true);
        $container->loadFromExtension($this->configurationKey(), [
            'crm' => [
                'enabled' => true,
            ],
        ]);
    }
}

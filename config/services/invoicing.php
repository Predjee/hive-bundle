<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Dompdf\Dompdf;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Invoicing\Application\Admin\InvoiceList\InvoiceListQueryInterface;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLayoutAuthorsInterface;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLogoSourceInterface;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceTextLocalesInterface;
use Yiggle\Hive\Invoicing\Application\EInvoice\Channel\AsEInvoiceChannel;
use Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\Message\ReconcileEInvoiceDeliveries;
use Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\Message\SendEInvoice;
use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\AsPeppolAccessPoint;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceLinkGeneratorInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceRenderer;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceRendererInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\Message\IssueMissedInvoices;
use Yiggle\Hive\Invoicing\Application\Invoice\OrdersOwedAnInvoiceInterface;
use Yiggle\Hive\Invoicing\Application\Layout\AsInvoiceBlock;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockRegistry;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceLayoutRendererInterface;
use Yiggle\Hive\Invoicing\Application\Order\InvoiceOrderDocuments;
use Yiggle\Hive\Invoicing\Domain\Event\CreditNoteIssuedEvent;
use Yiggle\Hive\Invoicing\Domain\Event\InvoiceIssuedEvent;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockCatalogInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\EInvoiceDeliveryRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\FormInvoiceSettingsRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceLayoutRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Invoicing\Infrastructure\Doctrine\EInvoiceDeliveryRepository;
use Yiggle\Hive\Invoicing\Infrastructure\Doctrine\FormInvoiceSettingsRepository;
use Yiggle\Hive\Invoicing\Infrastructure\Doctrine\InvoiceLayoutRepository;
use Yiggle\Hive\Invoicing\Infrastructure\Doctrine\InvoiceListQuery;
use Yiggle\Hive\Invoicing\Infrastructure\Doctrine\InvoiceRepository;
use Yiggle\Hive\Invoicing\Infrastructure\Doctrine\OrdersOwedAnInvoiceQuery;
use Yiggle\Hive\Invoicing\Infrastructure\Sulu\Layout\SuluInvoiceLayoutAuthors;
use Yiggle\Hive\Invoicing\Infrastructure\Sulu\Layout\SuluInvoiceLogoSource;
use Yiggle\Hive\Invoicing\Infrastructure\Sulu\Layout\SuluInvoiceTextLocales;
use Yiggle\Hive\Invoicing\Infrastructure\Sulu\Search\AdminInvoiceIndexListener;
use Yiggle\Hive\Invoicing\Infrastructure\Sulu\Search\AdminInvoiceReindexProvider;
use Yiggle\Hive\Invoicing\Infrastructure\Symfony\InvoiceLinkGenerator;
use Yiggle\Hive\Invoicing\Infrastructure\Twig\HtmlInvoiceRenderer;
use Yiggle\Hive\Ordering\Application\Order\OrderDocumentsInterface;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;

/*
 * Invoicing context: invoices and credit notes of orders, their numbers, documents and the per-form answer to
 * "Send an invoice?". Registers nothing while yiggle_hive.commerce.enabled is false.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /**
     * @var array{
     *     enable_sulu: bool,
     *     commerce: array{enabled: bool, invoices: array{enabled: bool, keep_years: int, peppol: array{enabled: bool, access_point: string, recommand: array<string, string>}}},
     * } $config
     */
    $config = $builder->getParameter('yiggle_hive.config');
    if (! $config['commerce']['enabled']) {
        return;
    }

    $invoices = $config['commerce']['invoices']['enabled'];
    $builder->setParameter('yiggle_hive.commerce.invoices.keep_years', $config['commerce']['invoices']['keep_years']);
    $peppol = $config['commerce']['invoices']['peppol'];
    $builder->setParameter('yiggle_hive.commerce.invoices.peppol.enabled', $invoices && $peppol['enabled']);
    $builder->setParameter('yiggle_hive.commerce.invoices.peppol.access_point', $peppol['access_point']);
    foreach ($peppol['recommand'] as $name => $value) {
        $builder->setParameter('yiggle_hive.commerce.invoices.peppol.recommand.' . $name, $value);
    }
    if ($invoices) {
        SetupCheckParameters::addQueuedMessages($builder, IssueMissedInvoices::class, SendEInvoice::class, ReconcileEInvoiceDeliveries::class);
    }
    $builder->registerAttributeForAutoconfiguration(
        AsInvoiceBlock::class,
        static function (ChildDefinition $definition, AsInvoiceBlock $attribute): void {
            $definition->addTag(AsInvoiceBlock::TAG, [
                'key' => $attribute->key,
            ]);
        }
    );
    $builder->registerAttributeForAutoconfiguration(
        AsEInvoiceChannel::class,
        static function (ChildDefinition $definition, AsEInvoiceChannel $attribute): void {
            $definition->addTag(AsEInvoiceChannel::TAG, [
                'alias' => $attribute->alias,
                'priority' => $attribute->priority,
            ]);
        }
    );
    $builder->registerAttributeForAutoconfiguration(
        AsPeppolAccessPoint::class,
        static function (ChildDefinition $definition, AsPeppolAccessPoint $attribute): void {
            $definition->addTag(AsPeppolAccessPoint::TAG, [
                'alias' => $attribute->alias,
            ]);
        }
    );
    ModuleRoutes::add(
        $builder,
        website: ['@YiggleHiveBundle/src/Invoicing/UserInterface/Controller/Website/'],
        admin: ['@YiggleHiveBundle/src/Invoicing/UserInterface/Controller/Admin/'],
    );

    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('Yiggle\\Hive\\Invoicing\\', '../../src/Invoicing/')
        ->exclude([
            __DIR__ . '/../../src/Invoicing/Application/Admin/Message/',
            __DIR__ . '/../../src/Invoicing/Application/Admin/MessageHandler/',
            __DIR__ . '/../../src/Invoicing/Application/Invoice/Message/',
            __DIR__ . '/../../src/Invoicing/Application/EInvoice/Delivery/Message/',
            __DIR__ . '/../../src/Invoicing/Application/Overdue/Message/',
            __DIR__ . '/../../src/Invoicing/Domain/',
            ...(class_exists(Dompdf::class) ? [] : [__DIR__ . '/../../src/Invoicing/Infrastructure/Dompdf/']),
            __DIR__ . '/../../src/Invoicing/Infrastructure/Sulu/',
            __DIR__ . '/../../src/Invoicing/UserInterface/Controller/Admin/',
            // Issuing is the one thing the invoice switch turns on; reading issued invoices always works.
            ...($invoices ? [] : [
                __DIR__ . '/../../src/Invoicing/Application/Invoice/IssueInvoiceOnPayment.php',
                __DIR__ . '/../../src/Invoicing/Application/Invoice/IssueMissedInvoicesOnBusinessDetails.php',
                __DIR__ . '/../../src/Invoicing/Application/Invoice/MessageHandler/',
                __DIR__ . '/../../src/Invoicing/Application/Invoice/Monitoring/',
                __DIR__ . '/../../src/Invoicing/UserInterface/Command/IssueMissedInvoicesCommand.php',
                __DIR__ . '/../../src/Invoicing/Application/EInvoice/Delivery/SendEInvoiceOnIssue.php',
                __DIR__ . '/../../src/Invoicing/Application/EInvoice/Delivery/MessageHandler/',
                __DIR__ . '/../../src/Invoicing/Application/EInvoice/Delivery/EInvoiceDeliverySignalProvider.php',
                __DIR__ . '/../../src/Invoicing/Infrastructure/Scheduler/EInvoiceDeliveryTasks.php',
            ]),
        ]);

    $services->alias(InvoiceRepositoryInterface::class, InvoiceRepository::class);
    $services->alias(EInvoiceDeliveryRepositoryInterface::class, EInvoiceDeliveryRepository::class);
    $services->alias(InvoiceListQueryInterface::class, InvoiceListQuery::class);
    $services->alias(InvoiceLayoutRepositoryInterface::class, InvoiceLayoutRepository::class);
    $services->alias(InvoiceBlockCatalogInterface::class, InvoiceBlockRegistry::class);
    $services->alias(FormInvoiceSettingsRepositoryInterface::class, FormInvoiceSettingsRepository::class);
    $services->alias(InvoiceLinkGeneratorInterface::class, InvoiceLinkGenerator::class);
    $services->alias(InvoiceRendererInterface::class, InvoiceRenderer::class);
    $services->alias(InvoiceLayoutRendererInterface::class, HtmlInvoiceRenderer::class);
    $services->alias(OrdersOwedAnInvoiceInterface::class, OrdersOwedAnInvoiceQuery::class);
    $services->alias(OrderDocumentsInterface::class, InvoiceOrderDocuments::class);

    if (! $config['enable_sulu']) {
        return;
    }

    $services->load(
        'Yiggle\\Hive\\Invoicing\\Infrastructure\\Sulu\\',
        '../../src/Invoicing/Infrastructure/Sulu/'
    )->exclude([
        __DIR__ . '/../../src/Invoicing/Infrastructure/Sulu/Search/',
        ...($invoices ? [] : [
            __DIR__ . '/../../src/Invoicing/Infrastructure/Sulu/Admin/',
            __DIR__ . '/../../src/Invoicing/Infrastructure/Sulu/Metadata/',
            __DIR__ . '/../../src/Invoicing/Infrastructure/Sulu/Settings/InvoiceSection.php',
            __DIR__ . '/../../src/Invoicing/Infrastructure/Sulu/Settings/InvoiceRemindersSection.php',
        ]),
    ]);

    if ($invoices && $builder->hasExtension('sulu_search')) {
        $services->set(AdminInvoiceReindexProvider::class)
            ->tag('cmsig_seal.reindex_provider');
        $services->set(AdminInvoiceIndexListener::class)
            ->arg('$messageBus', service('sulu_message_bus'))
            ->tag('kernel.event_listener', [
                'event' => InvoiceIssuedEvent::class,
                'method' => 'onIssued',
            ])
            ->tag('kernel.event_listener', [
                'event' => CreditNoteIssuedEvent::class,
                'method' => 'onIssued',
            ])
            ->tag('doctrine.event_listener', [
                'event' => 'preRemove',
            ])
            ->tag('doctrine.event_listener', [
                'event' => 'postFlush',
            ]);
    }
    $services->alias(InvoiceLogoSourceInterface::class, SuluInvoiceLogoSource::class);
    $services->alias(InvoiceLayoutAuthorsInterface::class, SuluInvoiceLayoutAuthors::class);
    $services->alias(InvoiceTextLocalesInterface::class, SuluInvoiceTextLocales::class);
    // Admin writes are handled on sulu_message_bus, which only exists in a Sulu host.
    $services->load(
        'Yiggle\\Hive\\Invoicing\\Application\\Admin\\MessageHandler\\',
        '../../src/Invoicing/Application/Admin/MessageHandler/'
    );
    $services->load(
        'Yiggle\\Hive\\Invoicing\\UserInterface\\Controller\\Admin\\',
        '../../src/Invoicing/UserInterface/Controller/Admin/'
    );
};

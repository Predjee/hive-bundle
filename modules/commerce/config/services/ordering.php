<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Form\Application\Mail\OrganisationMailboxInterface;
use Yiggle\Hive\Ordering\Application\Business\BusinessMailbox;
use Yiggle\Hive\Ordering\Application\Business\BusinessTimeZone;
use Yiggle\Hive\Ordering\Application\Order\OrderBook;
use Yiggle\Hive\Ordering\Application\OrderLine\AsOrderLineSource;
use Yiggle\Hive\Ordering\Application\PaymentReference\AsPaymentReferenceScheme;
use Yiggle\Hive\Ordering\Infrastructure\Maker\MakeOrderLineSource;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Metadata\PaymentReferenceSchemeValuesProvider;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Metadata\TimeZoneValuesProvider;
use Yiggle\Hive\Shared\Application\Time\SiteTimeZoneInterface;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;
use Yiggle\Hive\Submission\Application\Receipt\StoredReceiptsInterface;

/*
 * Ordering context: orders and their lines, refunds and the shop settings.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /**
     * @var array{
     *     enable_sulu: bool,
     *     commerce: array{enabled: bool, invoices: array{enabled: bool, keep_years: int}},
     * } $config
     */
    $config = $builder->getParameter('yiggle_hive.config');
    // Read by the shop settings too: invoice numbers and business details only matter while invoices are on.
    $builder->setParameter('yiggle_hive.commerce.invoices.enabled', $config['commerce']['invoices']['enabled']);
    ModuleRoutes::add(
        $builder,
        admin: [\dirname(__DIR__, 2) . '/src/Ordering/UserInterface/Controller/Admin/'],
    );

    $builder->registerAttributeForAutoconfiguration(
        AsOrderLineSource::class,
        static function (ChildDefinition $definition, AsOrderLineSource $attribute): void {
            $definition->addTag(AsOrderLineSource::TAG, [
                'key' => $attribute->key,
                'kind' => $attribute->kind,
            ]);
        }
    );

    $builder->registerAttributeForAutoconfiguration(
        AsPaymentReferenceScheme::class,
        static function (ChildDefinition $definition, AsPaymentReferenceScheme $attribute): void {
            $definition->addTag(AsPaymentReferenceScheme::TAG, [
                'alias' => $attribute->alias,
            ]);
        }
    );

    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    // The maker and the Sulu admin parts have their own conditional registration.
    $services->load('Yiggle\\Hive\\Ordering\\', '../../src/Ordering/')
        ->exclude([
            __DIR__ . '/../../src/Ordering/Application/Admin/Message/',
            __DIR__ . '/../../src/Ordering/Application/Admin/MessageHandler/',
            __DIR__ . '/../../src/Ordering/Application/Handover/Message/',
            __DIR__ . '/../../src/Ordering/Domain/',
            __DIR__ . '/../../src/Ordering/Infrastructure/Maker/',
            __DIR__ . '/../../src/Ordering/Infrastructure/Sulu/',
            __DIR__ . '/../../src/Ordering/UserInterface/Controller/Admin/',
        ]);
    $services->load('Yiggle\\Hive\\Ordering\\Domain\\Repository\\', '../../src/Ordering/Domain/Repository/');

    $services->alias(OrganisationMailboxInterface::class, BusinessMailbox::class);
    $services->alias(StoredReceiptsInterface::class, OrderBook::class);
    $services->alias(SiteTimeZoneInterface::class, BusinessTimeZone::class);

    if ($config['enable_sulu']) {
        $services->load(
            'Yiggle\\Hive\\Ordering\\Infrastructure\\Sulu\\',
            '../../src/Ordering/Infrastructure/Sulu/'
        );
        $services->load(
            'Yiggle\\Hive\\Ordering\\UserInterface\\Controller\\Admin\\',
            '../../src/Ordering/UserInterface/Controller/Admin/'
        );
        // Admin writes are messages on Sulu's bus, which only exists with Sulu.
        $services->load(
            'Yiggle\\Hive\\Ordering\\Application\\Admin\\MessageHandler\\',
            '../../src/Ordering/Application/Admin/MessageHandler/'
        );

        $services->get(PaymentReferenceSchemeValuesProvider::class)->public();
        $services->get(TimeZoneValuesProvider::class)->public();
    }

    if (class_exists(\Symfony\Bundle\MakerBundle\Maker\AbstractMaker::class)) {
        $services->set(MakeOrderLineSource::class)->tag('maker.command');
    }
};

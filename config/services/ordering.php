<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Mailer\MailerInterface;
use Yiggle\Hive\Form\Application\Mail\OrganisationMailboxInterface;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivityLogInterface;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsAlertInterface;
use Yiggle\Hive\Ordering\Application\Business\BusinessMailbox;
use Yiggle\Hive\Ordering\Application\Business\BusinessProfile;
use Yiggle\Hive\Ordering\Application\Business\BusinessProfileInterface;
use Yiggle\Hive\Ordering\Application\Business\BusinessTimeZone;
use Yiggle\Hive\Ordering\Application\Connection\OrdersElsewhereInterface;
use Yiggle\Hive\Ordering\Application\ExtraPayment\ExtraPaymentsInterface;
use Yiggle\Hive\Ordering\Application\OfflinePayment\UnpaidOfflineOrdersInterface;
use Yiggle\Hive\Ordering\Application\Order\OrderBook;
use Yiggle\Hive\Ordering\Application\Order\OrdersOfSubmissionsInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\AsOrderLineSource;
use Yiggle\Hive\Ordering\Application\OrderLine\OrderLinesInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\OrderLineSourceRegistry;
use Yiggle\Hive\Ordering\Application\PaymentReference\AsPaymentReferenceScheme;
use Yiggle\Hive\Ordering\Application\Report\SalesFiguresInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderHandoverRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderStoreInterface;
use Yiggle\Hive\Ordering\Domain\Repository\RefundRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Ordering\Infrastructure\Doctrine\ExtraPaymentQuery;
use Yiggle\Hive\Ordering\Infrastructure\Doctrine\OrderHandoverRepository;
use Yiggle\Hive\Ordering\Infrastructure\Doctrine\OrderRepository;
use Yiggle\Hive\Ordering\Infrastructure\Doctrine\OrdersElsewhereQuery;
use Yiggle\Hive\Ordering\Infrastructure\Doctrine\RefundRepository;
use Yiggle\Hive\Ordering\Infrastructure\Doctrine\SalesFiguresQuery;
use Yiggle\Hive\Ordering\Infrastructure\Doctrine\ShopSettingsRepository;
use Yiggle\Hive\Ordering\Infrastructure\Maker\MakeOrderLineSource;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Activity\SuluOrderingActivityLog;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Metadata\PaymentReferenceSchemeValuesProvider;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Metadata\TimeZoneValuesProvider;
use Yiggle\Hive\Ordering\Infrastructure\Symfony\ShopSettingsAlertMailer;
use Yiggle\Hive\Shared\Application\Time\SiteTimeZoneInterface;
use Yiggle\Hive\Shared\Infrastructure\Mail\HiveMailer;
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
        admin: ['@YiggleHiveBundle/src/Ordering/UserInterface/Controller/Admin/'],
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

    // Every mail of the bundle takes its own transport and is counted.
    $services->defaults()
        ->autowire()
        ->autoconfigure()
        ->bind(MailerInterface::class, service(HiveMailer::class));

    // The maker and the Sulu admin parts have their own conditional registration.
    $services->load('Yiggle\\Hive\\Ordering\\', '../../src/Ordering/')
        ->exclude([
            __DIR__ . '/../../src/Ordering/Application/Admin/Message/',
            __DIR__ . '/../../src/Ordering/Application/Admin/MessageHandler/',
            __DIR__ . '/../../src/Ordering/Application/Handover/Message/',
            __DIR__ . '/../../src/Ordering/Application/Report/{CurrencySales,RateTotals,RefundedRates,SalesBasis,SalesPeriod,SalesQuestion}.php',
            __DIR__ . '/../../src/Ordering/Domain/',
            __DIR__ . '/../../src/Ordering/Infrastructure/Maker/',
            __DIR__ . '/../../src/Ordering/Infrastructure/Sulu/',
            __DIR__ . '/../../src/Ordering/Infrastructure/Symfony/ConnectedOrdersPass.php',
            __DIR__ . '/../../src/Ordering/Infrastructure/Symfony/OrderLineSourceKindsPass.php',
            __DIR__ . '/../../src/Ordering/UserInterface/Controller/Admin/',
        ]);

    $services->alias(OrderLinesInterface::class, OrderLineSourceRegistry::class);
    $services->alias(BusinessProfileInterface::class, BusinessProfile::class);
    $services->alias(OrganisationMailboxInterface::class, BusinessMailbox::class);
    $services->alias(OrderRepositoryInterface::class, OrderRepository::class);
    $services->alias(OrderStoreInterface::class, OrderRepository::class);
    $services->alias(SalesFiguresInterface::class, SalesFiguresQuery::class);
    $services->alias(OrdersElsewhereInterface::class, OrdersElsewhereQuery::class);
    $services->alias(OrderHandoverRepositoryInterface::class, OrderHandoverRepository::class);
    $services->alias(RefundRepositoryInterface::class, RefundRepository::class);
    $services->alias(ExtraPaymentsInterface::class, ExtraPaymentQuery::class);
    $services->alias(OrdersOfSubmissionsInterface::class, OrderRepository::class);
    $services->alias(UnpaidOfflineOrdersInterface::class, OrderRepository::class);
    $services->alias(StoredReceiptsInterface::class, OrderBook::class);
    $services->alias(ShopSettingsRepositoryInterface::class, ShopSettingsRepository::class);
    $services->alias(SiteTimeZoneInterface::class, BusinessTimeZone::class);
    $services->alias(ShopSettingsAlertInterface::class, ShopSettingsAlertMailer::class);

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

        $services->alias(OrderingActivityLogInterface::class, SuluOrderingActivityLog::class);
        $services->get(PaymentReferenceSchemeValuesProvider::class)->public();
        $services->get(TimeZoneValuesProvider::class)->public();
    }

    if (class_exists(\Symfony\Bundle\MakerBundle\Maker\AbstractMaker::class)) {
        $services->set(MakeOrderLineSource::class)->tag('maker.command');
    }
};

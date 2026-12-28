<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Yiggle\Hive\Discount\Application\Admin\DiscountActivityLogInterface;
use Yiggle\Hive\Discount\Infrastructure\Sulu\Activity\SuluDiscountActivityLog;
use Yiggle\Hive\Discount\Infrastructure\Sulu\Settings\DiscountCodesSection;
use Yiggle\Hive\Discount\UserInterface\Controller\Admin\DiscountAdminController;
use Yiggle\Hive\Discount\UserInterface\Controller\Admin\DiscountCodeAdminController;
use Yiggle\Hive\Discount\UserInterface\Controller\Admin\DiscountCodeAnswers;
use Yiggle\Hive\Discount\UserInterface\Controller\Admin\DiscountCodeSeriesAdminController;
use Yiggle\Hive\Discount\UserInterface\Controller\Admin\DiscountCodeSeriesDownloadController;
use Yiggle\Hive\Discount\UserInterface\Controller\Admin\DiscountFormAccess;
use Yiggle\Hive\Discount\UserInterface\Controller\Admin\DiscountListRows;
use Yiggle\Hive\Form\Application\Admin\Overview\FormOverviewWarningsInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLogoSourceInterface;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceTextLocalesInterface;
use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\AsPeppolAccessPoint;
use Yiggle\Hive\Invoicing\Infrastructure\Sulu\Inbox\InvoiceDocumentsDetailContributor;
use Yiggle\Hive\Invoicing\Infrastructure\Sulu\Settings\InvoiceRemindersSection;
use Yiggle\Hive\Invoicing\Infrastructure\Sulu\Settings\InvoiceSection;
use Yiggle\Hive\Invoicing\UserInterface\Controller\Admin\InvoiceAdminController;
use Yiggle\Hive\Invoicing\UserInterface\Controller\Admin\InvoiceCorrectionAdminController;
use Yiggle\Hive\Invoicing\UserInterface\Controller\Admin\InvoiceLayoutAdminController;
use Yiggle\Hive\Invoicing\UserInterface\Controller\Admin\InvoiceLayoutVersionsAdminController;
use Yiggle\Hive\Invoicing\UserInterface\Controller\Admin\InvoiceListAdminController;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivityLogInterface;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Activity\SuluOrderingActivityLog;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Inbox\CancelledWithMoneyDetailContributor;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Inbox\ExtraPaymentAccess;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Inbox\ExtraPaymentDetailContributor;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Metadata\PaymentReferenceSchemeValuesProvider;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Metadata\ShopSettingsForm;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Metadata\TimeZoneValuesProvider;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Overview\ShopSetupWarnings;
use Yiggle\Hive\Payment\Application\AsPaymentProvider;
use Yiggle\Hive\Payment\Infrastructure\Sulu\AskedPaymentDetailContributor;
use Yiggle\Hive\Payment\Infrastructure\Sulu\FixedAmountTaxValuesProvider;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Overview\PaymentWarnings;
use Yiggle\Hive\Payment\Infrastructure\Sulu\PaymentMoneySection;
use Yiggle\Hive\Payment\Infrastructure\Sulu\PaymentProviderValuesProvider;
use Yiggle\Hive\Payment\Infrastructure\Sulu\PaymentSubmissionDetailContributor;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Settings\CurrencyValuesProvider;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Settings\PaymentMailsSection;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Settings\PaymentSection;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Settings\PaymentTextsSection;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionSectionsInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionTimelineInterface;
use Yiggle\Hive\Tax\Application\Regime\EuVat\VatNumberRegistryInterface;
use Yiggle\Hive\Tax\Infrastructure\Sulu\NonEuVatCountryValuesProvider;
use Yiggle\Hive\Tax\Infrastructure\Sulu\SellerCountryValuesProvider;
use Yiggle\Hive\Tax\Infrastructure\Sulu\Settings\CustomerTaxSection;
use Yiggle\Hive\Tests\Support\Invoicing\FakeInvoiceLogoSource;
use Yiggle\Hive\Tests\Support\Invoicing\FakePeppolAccessPoint;
use Yiggle\Hive\Tests\Support\Invoicing\FixedInvoiceTextLocales;
use Yiggle\Hive\Tests\Support\Kernel\Payment\TestPaymentProvider;
use Yiggle\Hive\Tests\Support\Tax\FakeVatNumberRegistry;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure()
        ->public();

    $services->set(TestPaymentProvider::class)
        ->tag(AsPaymentProvider::TAG, [
            'alias' => 'test',
        ]);

    // Tests never call the real EU VAT register.
    $services->set(FakePeppolAccessPoint::class)
        ->public()
        ->tag(AsPeppolAccessPoint::TAG, [
            'alias' => 'test',
        ]);
    $services->set(FakeVatNumberRegistry::class);
    $services->alias(VatNumberRegistryInterface::class, FakeVatNumberRegistry::class)->public();

    // The test kernel runs with enable_sulu off, so nothing loads the Sulu settings sections.
    $services->set(PaymentSection::class)
        ->tag(FormSettingsSectionInterface::class);
    $services->set(CustomerTaxSection::class)
        ->tag(FormSettingsSectionInterface::class);
    $services->set(InvoiceSection::class)
        ->tag(FormSettingsSectionInterface::class);
    $services->set(InvoiceRemindersSection::class)
        ->tag(FormSettingsSectionInterface::class);
    $services->set(PaymentWarnings::class)
        ->tag(FormOverviewWarningsInterface::class);
    $services->set(ShopSetupWarnings::class)
        ->tag(FormOverviewWarningsInterface::class);
    $services->set(DiscountCodesSection::class)
        ->tag(FormSettingsSectionInterface::class);
    $services->set(PaymentTextsSection::class)
        ->tag(FormSettingsSectionInterface::class);
    $services->set(PaymentMailsSection::class)
        ->tag(FormSettingsSectionInterface::class);
    $services->set(PaymentMoneySection::class);
    $services->set(AskedPaymentDetailContributor::class);
    $services->set(PaymentSubmissionDetailContributor::class)
        ->tag(SubmissionSectionsInterface::class)
        ->tag(SubmissionTimelineInterface::class);
    $services->set(InvoiceDocumentsDetailContributor::class)
        ->tag(SubmissionSectionsInterface::class);
    $services->set(ExtraPaymentAccess::class);
    $services->set(CancelledWithMoneyDetailContributor::class);
    $services->set(ExtraPaymentDetailContributor::class)
        ->tag(SubmissionSectionsInterface::class);

    foreach (['Discount', 'Tax', 'Ordering', 'Invoicing'] as $context) {
        $services->load(
            'Yiggle\\Hive\\' . $context . '\\Application\\Admin\\MessageHandler\\',
            '../../modules/commerce/src/' . $context . '/Application/Admin/MessageHandler/'
        );
    }

    $services->set(SuluOrderingActivityLog::class);
    $services->alias(OrderingActivityLogInterface::class, SuluOrderingActivityLog::class);
    $services->set(SuluDiscountActivityLog::class);
    $services->alias(DiscountActivityLogInterface::class, SuluDiscountActivityLog::class);

    $services->set(DiscountFormAccess::class);
    $services->set(DiscountCodeAnswers::class);
    $services->set(DiscountListRows::class);
    $services->set(DiscountAdminController::class)
        ->tag('controller.service_arguments');
    $services->set(DiscountCodeAdminController::class)
        ->tag('controller.service_arguments');
    $services->set(DiscountCodeSeriesDownloadController::class)
        ->tag('controller.service_arguments');
    $services->set(DiscountCodeSeriesAdminController::class)
        ->tag('controller.service_arguments');
    $services->load('Yiggle\\Hive\\Ordering\\UserInterface\\Controller\\Admin\\', dirname(__DIR__, 2) . '/modules/commerce/src/Ordering/UserInterface/Controller/Admin/')
        ->tag('controller.service_arguments');
    $services->set(InvoiceAdminController::class)
        ->tag('controller.service_arguments');
    $services->set(InvoiceCorrectionAdminController::class)
        ->tag('controller.service_arguments');
    $services->set(InvoiceListAdminController::class)
        ->tag('controller.service_arguments');
    $services->set(InvoiceLayoutAdminController::class)
        ->tag('controller.service_arguments');
    $services->set(InvoiceLayoutVersionsAdminController::class)
        ->tag('controller.service_arguments');
    $services->set(FakeInvoiceLogoSource::class);
    $services->alias(InvoiceLogoSourceInterface::class, FakeInvoiceLogoSource::class);
    $services->set(FixedInvoiceTextLocales::class);
    $services->alias(InvoiceTextLocalesInterface::class, FixedInvoiceTextLocales::class);

    $services->set(ShopSettingsForm::class)
        ->tag(AdminFormInterface::class);
    $services->set(SellerCountryValuesProvider::class)
        ->autowire()
        ->public();
    $services->set(NonEuVatCountryValuesProvider::class)
        ->autowire()
        ->public();
    $services->set(PaymentProviderValuesProvider::class)
        ->autowire()
        ->public();

    $services->set(CurrencyValuesProvider::class)
        ->autowire()
        ->public();
    $services->set(FixedAmountTaxValuesProvider::class)
        ->autowire()
        ->public();
    $services->set(PaymentReferenceSchemeValuesProvider::class)
        ->autowire()
        ->public();
    $services->set(TimeZoneValuesProvider::class)
        ->autowire()
        ->public();
};

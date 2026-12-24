<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Sulu\Metadata;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsDataMapper;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsSummaries;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Model\Shop\PaymentDetails;
use Yiggle\Hive\Ordering\Domain\Shop\InvoiceNumberFormat;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsChoiceCard;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;
use Yiggle\Hive\Tax\Infrastructure\Sulu\NonEuVatCountryValuesProvider;
use Yiggle\Hive\Tax\Infrastructure\Sulu\SellerCountryValuesProvider;

/**
 * @internal
 */
final readonly class ShopSettingsForm implements AdminFormInterface
{
    private const string LABEL = 'yiggle_hive.commerce.shop_settings.';

    /**
     * Only while the saved seller sells under it.
     */
    private const string EU_VAT = 'taxRegime == "eu_vat"';

    private const string CUSTOMERS = 'yiggle_hive.commerce.customers.';

    private const string CHARGED = 'taxStatus == "' . ShopSettingsDataMapper::TAX_CHARGED . '"';

    public function __construct(
        #[Autowire(param: 'yiggle_hive.commerce.invoices.enabled')]
        private bool $invoices,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return OrderingAdminKeys::FORM_SHOP_SETTINGS;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $business = $form->section(ShopSettingsSummaries::BUSINESS)
            ->title(self::LABEL . 'business.title')
            ->help(self::LABEL . 'business.info');
        self::address($business);
        $this->payment($business);

        $vat = $form->section(ShopSettingsSummaries::TAX)
            ->title(self::LABEL . 'tax.title')
            ->help(self::LABEL . 'tax.info');
        self::charges($vat);
        self::customers($vat);
        self::euVat($vat);

        if ($this->invoices) {
            self::invoices($form->section(ShopSettingsSummaries::INVOICES)
                ->title(self::LABEL . 'invoices.title')
                ->help(self::LABEL . 'invoices.info'));
        }
    }

    private static function address(SettingsSectionBuilder $business): void
    {
        $business->text('companyName', self::LABEL . 'business.company_name')->colspan(12);
        $business->text('address', self::LABEL . 'business.address')->colspan(12);
        $business->text('postalCode', self::LABEL . 'business.postal_code')->colspan(4);
        $business->text('city', self::LABEL . 'business.city')->colspan(8);
        $business->singleSelect('country', self::LABEL . 'business.country')->colspan(6)->required()
            ->help(self::LABEL . 'business.country_info')
            ->choicesFrom(SellerCountryValuesProvider::class);
        $business->text('subdivision', self::LABEL . 'business.subdivision')->colspan(6)
            ->help(self::LABEL . 'business.subdivision_info')
            ->visibleIf(\sprintf('country in %s', ShopSettingsDataMapper::REGION_COUNTRIES));
        $business->text('taxNumber', self::LABEL . 'business.vat_number')->colspan(6)
            ->help(self::LABEL . 'business.vat_number_info')
            ->visibleIf(self::CHARGED);
        $business->text('chamberOfCommerceNumber', self::LABEL . 'business.chamber_of_commerce_number')->colspan(6);
    }

    /**
     * Where the money goes, and with invoices on, the payment term and e-invoice address.
     */
    private function payment(SettingsSectionBuilder $business): void
    {
        $business->text('bankAccount', self::LABEL . 'business.bank_account')->colspan(6)
            ->help(self::LABEL . 'business.bank_account_info');
        $business->text('bic', self::LABEL . 'business.bic')->colspan(6)
            ->help(self::LABEL . 'business.bic_info');
        $outsideSepa = \sprintf('!(country in %s)', ShopSettingsDataMapper::SEPA_COUNTRIES);
        $business->text('bankCode', self::LABEL . 'business.bank_code')->colspan(6)
            ->help(self::LABEL . 'business.bank_code_info')
            ->visibleIf($outsideSepa);
        $business->text('bankName', self::LABEL . 'business.bank_name')->colspan(6)
            ->visibleIf($outsideSepa);
        $business->email('invoiceEmail', self::LABEL . 'business.invoice_email')->colspan(6)
            ->help(self::LABEL . 'business.invoice_email_info');
        if ($this->invoices) {
            $business->number('paymentTermDays', self::LABEL . 'business.payment_term')->colspan(6)
                ->help(self::LABEL . 'business.payment_term_info')
                ->param('min', 0)
                ->param('max', 365);
            $business->text('electronicAddress', self::LABEL . 'business.electronic_address')->colspan(6)
                ->help(self::LABEL . 'business.electronic_address_info')
                ->visibleIf(\sprintf('buyers != "%s" || %s == true', Buyers::Consumers->value, ShopSettingsDataMapper::FORMS_SELL_TO_BUSINESSES));
        }
    }

    private static function charges(SettingsSectionBuilder $vat): void
    {
        $vat->singleSelect('taxStatus', self::LABEL . 'tax.charges')->required()
            ->help(self::LABEL . 'tax.charges_info')
            ->defaultValue(ShopSettingsDataMapper::TAX_CHARGED)
            ->param('display', 'switch')
            ->param('on_value', ShopSettingsDataMapper::TAX_CHARGED)
            ->param('off_value', ShopSettingsDataMapper::TAX_NOT_CHARGED)
            ->choices([
                ShopSettingsDataMapper::TAX_CHARGED => self::LABEL . 'tax.charged',
                ShopSettingsDataMapper::TAX_NOT_CHARGED => self::LABEL . 'tax.not_charged',
            ]);
        $vat->field('taxRates', 'hive_tax_rates')
            ->visibleIf(self::CHARGED);
    }

    private static function customers(SettingsSectionBuilder $vat): void
    {
        $charged = self::CHARGED;
        $vat->singleSelect('buyers', self::CUSTOMERS . 'buyers')->required()->colspan(6)
            ->visibleIf($charged)
            ->defaultValue(Buyers::Consumers->value)
            ->choices([
                Buyers::Consumers->value => self::CUSTOMERS . 'buyers_consumers',
                Buyers::ConsumersAndBusinesses->value => self::CUSTOMERS . 'buyers_consumers_and_businesses',
                Buyers::Businesses->value => self::CUSTOMERS . 'buyers_businesses',
            ]);
        $vat->singleSelect('salesRegion', self::CUSTOMERS . 'region')->required()->colspan(6)
            ->visibleIf($charged)
            ->defaultValue(SalesRegion::HomeCountry->value)
            ->help(self::CUSTOMERS . 'region_info')
            ->choices([
                SalesRegion::HomeCountry->value => self::CUSTOMERS . 'region_home_country',
                SalesRegion::Abroad->value => self::CUSTOMERS . 'region_abroad',
            ]);
    }

    /**
     * Only for a seller in the EU, and the threshold questions only while it sells abroad.
     */
    private static function euVat(SettingsSectionBuilder $vat): void
    {
        $charged = self::CHARGED;
        $abroad = \sprintf('%s && %s && (salesRegion == "%s" || %s == true)', $charged, self::EU_VAT, SalesRegion::Abroad->value, ShopSettingsDataMapper::FORMS_SELL_ABROAD);
        $vat->singleSelect('euThreshold', self::LABEL . 'vat.eu_threshold')
            ->help(self::LABEL . 'vat.eu_threshold_info')
            ->visibleIf($abroad)
            ->cards([
                ShopSettingsDataMapper::BELOW_THRESHOLD => new SettingsChoiceCard(self::LABEL . 'vat.eu_threshold_below', self::LABEL . 'vat.eu_threshold_below_info', 'home'),
                ShopSettingsDataMapper::ABOVE_THRESHOLD => new SettingsChoiceCard(self::LABEL . 'vat.eu_threshold_above', self::LABEL . 'vat.eu_threshold_above_info', 'globe'),
            ]);
        $vat->select('vatRegistrations', self::LABEL . 'vat.registrations_outside_eu')
            ->help(self::LABEL . 'vat.registrations_outside_eu_info')
            ->visibleIf($abroad)
            ->choicesFrom(NonEuVatCountryValuesProvider::class);
        $vat->switch('checkVatNumbers', self::LABEL . 'vat.check_vat_numbers')
            ->help(self::LABEL . 'vat.check_vat_numbers_info')
            ->visibleIf(\sprintf(
                '%s && %s && (buyers != "%s" || %s == true)',
                $charged,
                self::EU_VAT,
                Buyers::Consumers->value,
                ShopSettingsDataMapper::FORMS_SELL_TO_BUSINESSES,
            ));
    }

    private static function invoices(SettingsSectionBuilder $invoices): void
    {
        $invoices->text('invoicePrefix', self::LABEL . 'invoices.prefix')->colspan(4)
            ->help(self::LABEL . 'invoices.prefix_info');
        $invoices->switch('invoiceNumberWithYear', self::LABEL . 'invoices.with_year')->colspan(4)
            ->help(self::LABEL . 'invoices.with_year_info')
            ->param('default_value', true);
        $invoices->number('invoiceNumberDigits', self::LABEL . 'invoices.digits')->colspan(4)->required()
            ->param('min', InvoiceNumberFormat::MIN_DIGITS)
            ->param('max', InvoiceNumberFormat::MAX_DIGITS);
        $invoices->field('invoiceNumberPreview', 'hive_invoice_number_preview');
        $invoices->singleSelect('paymentReferenceScheme', self::LABEL . 'invoices.payment_reference')->colspan(6)->required()
            ->help(self::LABEL . 'invoices.payment_reference_info')
            ->defaultValue(PaymentDetails::DEFAULT_PAYMENT_REFERENCE_SCHEME)
            ->choicesFrom(PaymentReferenceSchemeValuesProvider::class);
        $invoices->singleSelect('timeZone', self::LABEL . 'invoices.time_zone')->colspan(6)
            ->help(self::LABEL . 'invoices.time_zone_info')
            ->choicesFrom(TimeZoneValuesProvider::class);
    }
}

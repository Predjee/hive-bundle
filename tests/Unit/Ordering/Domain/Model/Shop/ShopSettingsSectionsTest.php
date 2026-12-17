<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ordering\Domain\Model\Shop;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Model\Shop\BusinessDetails;
use Yiggle\Hive\Ordering\Domain\Model\Shop\InvoicingDetails;
use Yiggle\Hive\Ordering\Domain\Model\Shop\PaymentDetails;
use Yiggle\Hive\Ordering\Domain\Model\Shop\TaxProfile;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Ordering\Domain\Shop\BankAccount;
use Yiggle\Hive\Ordering\Domain\Shop\ElectronicAddress;
use Yiggle\Hive\Ordering\Domain\Shop\InvoiceNumberFormat;
use Yiggle\Hive\Shared\Domain\Tax\TaxJurisdiction;
use Yiggle\Hive\Tax\Domain\Model\NonEuVatCountry;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;

final class ShopSettingsSectionsTest extends TestCase
{
    public function testTheBusinessChangesCountryAndTaxNumberTogether(): void
    {
        $business = new BusinessDetails()->withHome(TaxJurisdiction::subdivision('CA', 'QC'), '123456789RT0001');

        self::assertSame('CA', $business->country());
        self::assertSame('QC', $business->jurisdiction()->subdivision);
        self::assertSame('123456789RT0001', $business->taxNumber());
        self::assertSame('NL', new BusinessDetails()->country(), 'A change gives new details and leaves the old ones.');
    }

    public function testASellerIsEstablishedInACountryOrASubdivisionAndHasAShortTaxNumber(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new BusinessDetails()->withHome(TaxJurisdiction::country('NL'), str_repeat('1', BusinessDetails::MAX_TAX_NUMBER_LENGTH + 1));
    }

    public function testThePaymentDetailsKeepABankAccountAndATermWithinAYear(): void
    {
        $payment = new PaymentDetails()->withBankAccount(BankAccount::iban('NL91ABNA0417164300'))->withPaymentTerm(30);

        self::assertSame('NL91 ABNA 0417 1643 00', $payment->bankAccount()?->formattedNumber());
        self::assertSame(30, $payment->paymentTermDays());
        self::assertSame(PaymentDetails::DEFAULT_PAYMENT_REFERENCE_SCHEME, $payment->paymentReferenceScheme());

        $this->expectException(\InvalidArgumentException::class);
        $payment->withPaymentTerm(PaymentDetails::MAX_TERM_DAYS + 1);
    }

    public function testTheTaxProfileCountsAsBelowTheEuThresholdUntilItIsAnswered(): void
    {
        $tax = new TaxProfile();
        self::assertFalse($tax->hasAnsweredEuThreshold());
        self::assertFalse($tax->isAboveEuThreshold());

        $answered = $tax->withEuThreshold(true)->withCustomers(Buyers::Businesses, SalesRegion::Abroad);
        self::assertTrue($answered->isAboveEuThreshold());
        self::assertSame(Buyers::Businesses, $answered->buyers());
        self::assertSame(SalesRegion::Abroad, $answered->salesRegion());
    }

    public function testRegistrationsOutsideTheEuAreKeptOnceAndInOrder(): void
    {
        $tax = new TaxProfile()->withVatRegistrationsOutsideEu([NonEuVatCountry::Norway, NonEuVatCountry::Switzerland, NonEuVatCountry::Norway]);

        self::assertSame(['CH', 'NO'], $tax->vatRegistrationsOutsideEu());
        self::assertSame([], $tax->withVatRegistrationsOutsideEu([])->vatRegistrationsOutsideEu());
    }

    public function testTheInvoicingDetailsKeepTheNumberFormatAndTheGivenAddress(): void
    {
        $invoicing = new InvoicingDetails()
            ->withNumberFormat(new InvoiceNumberFormat('F-', false, 6))
            ->withElectronicAddress(ElectronicAddress::tryFrom('0106:12345678'));

        self::assertSame('F-', $invoicing->numberFormat()->prefix);
        self::assertFalse($invoicing->numberFormat()->withYear);
        self::assertSame('0106:12345678', $invoicing->givenElectronicAddress()?->toString());
    }

    public function testTheElectronicAddressIsDerivedFromTheChamberOfCommerceNumberUnlessOneIsGiven(): void
    {
        $settings = new ShopSettings();
        $settings->changeBusiness($settings->business()->withChamberOfCommerceNumber('12345678'));

        self::assertSame('0106:12345678', $settings->electronicAddress()?->toString());

        $settings->changeInvoicing($settings->invoicing()->withElectronicAddress(ElectronicAddress::tryFrom('9944:NL123456789B01')));
        self::assertSame('9944:NL123456789B01', $settings->electronicAddress()?->toString());
    }

    public function testTheValuesListEveryFieldInTheOrderChangesAreShown(): void
    {
        self::assertSame(
            ['companyName', 'address', 'postalCode', 'city', 'country', 'subdivision', 'taxNumber', 'chamberOfCommerceNumber',
                'bankAccount', 'invoiceEmail', 'electronicAddress', 'paymentTermDays', 'paymentReferenceScheme', 'timeZone',
                'chargesTax', 'checkVatNumbers', 'buyers', 'salesRegion', 'aboveEuThreshold', 'vatRegistrationsOutsideEu',
                'invoicePrefix', 'invoiceNumberWithYear', 'invoiceNumberDigits'],
            array_keys(new ShopSettings()->values()),
        );
    }
}

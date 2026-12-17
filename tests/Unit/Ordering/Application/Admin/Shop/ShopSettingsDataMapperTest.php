<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ordering\Application\Admin\Shop;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Ordering\Application\Admin\Shop\InvalidShopSettings;
use Yiggle\Hive\Ordering\Application\Admin\Shop\Section\BusinessSectionMapper;
use Yiggle\Hive\Ordering\Application\Admin\Shop\Section\InvoicingSectionMapper;
use Yiggle\Hive\Ordering\Application\Admin\Shop\Section\PaymentSectionMapper;
use Yiggle\Hive\Ordering\Application\Admin\Shop\Section\TaxSectionMapper;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsDataMapper;
use Yiggle\Hive\Ordering\Application\PaymentReference\PaymentReferenceSchemes;
use Yiggle\Hive\Ordering\Application\PaymentReference\Scheme\BelgianStructuredCommunication;
use Yiggle\Hive\Ordering\Application\PaymentReference\Scheme\CreditorReference;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;

final class ShopSettingsDataMapperTest extends TestCase
{
    public function testWhatTheAdministratorEntersIsStoredAndReadBack(): void
    {
        $settings = new ShopSettings();
        $mapper = self::mapper();

        $mapper->apply($settings, [
            'companyName' => '  Wandelclub  ',
            'address' => 'Dorpsstraat 1',
            'postalCode' => '7891 AB',
            'city' => 'Klazienaveen',
            'country' => 'NL',
            'taxNumber' => 'NL 8191.97.009.B01',
            'chamberOfCommerceNumber' => '40123456',
            'bankAccount' => 'nl91 abna 0417 1643 00',
            'invoiceEmail' => 'boekhouding@example.org',
            'paymentTermDays' => '30',
            'taxStatus' => ShopSettingsDataMapper::TAX_CHARGED,
            'checkVatNumbers' => true,
            'euThreshold' => ShopSettingsDataMapper::ABOVE_THRESHOLD,
            'vatRegistrations' => ['GB', 'CH', 'GB'],
        ]);

        $read = $mapper->read($settings);
        self::assertSame('Wandelclub', $read['companyName']);
        self::assertSame('NL', $read['country']);
        self::assertSame('NL819197009B01', $read['taxNumber']);
        self::assertSame('NL91ABNA0417164300', $settings->payment()->bankAccount()?->iban);
        self::assertSame(30, $read['paymentTermDays']);
        self::assertSame(ShopSettingsDataMapper::TAX_CHARGED, $read['taxStatus']);
        self::assertTrue($settings->tax()->checksVatNumbers());
        self::assertTrue($settings->tax()->isAboveEuThreshold());
        self::assertSame(['CH', 'GB'], $read['vatRegistrations']);
        self::assertNull($read['electronicAddress']);
        self::assertSame('0106:40123456', $settings->electronicAddress()?->toString());
    }

    public function testADomesticAccountIsStoredWhereBanksHaveNoIban(): void
    {
        $settings = new ShopSettings();
        $mapper = self::mapper();

        $mapper->apply($settings, [
            'country' => 'US',
            'bankAccount' => '000123456789',
            'bic' => 'BOFAUS3N',
            'bankCode' => '026009593',
            'bankName' => 'Bank of America',
        ]);

        $read = $mapper->read($settings);
        self::assertSame('000123456789', $read['bankAccount']);
        self::assertSame('BOFAUS3N', $read['bic']);
        self::assertSame('026009593', $read['bankCode']);
        self::assertSame('Bank of America', $read['bankName']);
    }

    public function testThePaymentReferenceAndTimeZoneAreStored(): void
    {
        $settings = new ShopSettings();
        $mapper = self::mapper();

        $mapper->apply($settings, [
            'paymentReferenceScheme' => BelgianStructuredCommunication::ALIAS,
            'timeZone' => 'America/New_York',
        ]);

        self::assertSame(BelgianStructuredCommunication::ALIAS, $mapper->read($settings)['paymentReferenceScheme']);
        self::assertSame('America/New_York', $settings->getTimeZone()->getName());

        $mapper->apply($settings, [
            'timeZone' => '',
        ]);
        self::assertNull($mapper->read($settings)['timeZone']);
    }

    public function testAnEmptyBankAccountRemovesIt(): void
    {
        $settings = new ShopSettings();
        $mapper = self::mapper();
        $mapper->apply($settings, [
            'bankAccount' => 'NL91ABNA0417164300',
            'bic' => 'ABNANL2A',
        ]);

        $mapper->apply($settings, [
            'bankAccount' => '',
        ]);

        self::assertNull($settings->payment()->bankAccount());
    }

    public function testAGivenPeppolIdIsStoredAndEmptiedAgain(): void
    {
        $settings = new ShopSettings();
        $mapper = self::mapper();

        $mapper->apply($settings, [
            'electronicAddress' => ' 0190 : 00000099999999990001 ',
        ]);
        self::assertSame('0190:00000099999999990001', $mapper->read($settings)['electronicAddress']);

        $mapper->apply($settings, [
            'electronicAddress' => '',
        ]);
        self::assertNull($mapper->read($settings)['electronicAddress']);
    }

    public function testASellerOutsideTheEuKeepsTheirStateAndTaxNumberAsWritten(): void
    {
        $settings = new ShopSettings();
        $mapper = self::mapper();

        $mapper->apply($settings, [
            'country' => 'US',
            'subdivision' => 'ca',
            'taxNumber' => '12-3456789',
        ]);

        self::assertSame('US-CA', $settings->business()->jurisdiction()->code());
        self::assertSame('12-3456789', $mapper->read($settings)['taxNumber']);

        $mapper->apply($settings, [
            'country' => 'NL',
            'subdivision' => null,
            'taxNumber' => null,
        ]);
        self::assertSame('NL', $settings->business()->jurisdiction()->code());
    }

    public function testNoVatRegistrationsOutsideTheEuIsAnEmptyList(): void
    {
        $settings = new ShopSettings();
        $mapper = self::mapper();
        $mapper->apply($settings, [
            'vatRegistrations' => ['NO'],
        ]);

        $mapper->apply($settings, [
            'vatRegistrations' => null,
        ]);

        self::assertSame([], $mapper->read($settings)['vatRegistrations']);
        self::assertNull($settings->values()['vatRegistrationsOutsideEu']);
    }

    public function testAMissingKeyKeepsWhatIsStored(): void
    {
        $settings = new ShopSettings();
        $mapper = self::mapper();
        $mapper->apply($settings, [
            'country' => 'BE',
            'invoiceEmail' => 'facturen@example.be',
            'euThreshold' => ShopSettingsDataMapper::BELOW_THRESHOLD,
        ]);

        $mapper->apply($settings, [
            'city' => 'Gent',
            'euThreshold' => null,
        ]);

        self::assertSame('BE', $settings->business()->country());
        self::assertSame('facturen@example.be', $settings->invoicing()->invoiceEmail());
        self::assertTrue($settings->tax()->hasAnsweredEuThreshold(), 'Leaving the threshold empty keeps the earlier answer.');
        self::assertFalse($settings->tax()->isAboveEuThreshold());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refused(): iterable
    {
        yield 'a Peppol ID without its scheme' => [[
            'electronicAddress' => '12345678',
        ], 'electronicAddress'];
        yield 'a country that does not exist' => [[
            'country' => 'XX',
        ], 'country'];
        yield 'a subdivision that is no code' => [[
            'country' => 'US',
            'subdivision' => 'C-A',
        ], 'subdivision'];
        yield 'a tax number with other signs' => [[
            'country' => 'US',
            'taxNumber' => '12-345<b>',
        ], 'taxNumber'];
        yield 'a VAT number of another country' => [[
            'country' => 'NL',
            'taxNumber' => 'BE0123456749',
        ], 'taxNumber'];
        yield 'a chamber of commerce number with other signs' => [[
            'chamberOfCommerceNumber' => '4012<script>',
        ], 'chamberOfCommerceNumber'];
        yield 'an IBAN with a wrong check' => [[
            'bankAccount' => 'NL00ABNA0417164300',
        ], 'bankAccount'];
        yield 'a payment reference that is no scheme' => [[
            'paymentReferenceScheme' => 'kid',
        ], 'paymentReferenceScheme'];
        yield 'a time zone that does not exist' => [[
            'timeZone' => 'Europe/Atlantis',
        ], 'timeZone'];
        yield 'a domestic account number in a SEPA country' => [[
            'country' => 'NL',
            'bankAccount' => '417164300',
        ], 'bankAccount'];
        yield 'an invalid BIC' => [[
            'bankAccount' => 'NL91ABNA0417164300',
            'bic' => 'ABNA',
        ], 'bic'];
        yield 'a bank code with markup' => [[
            'country' => 'US',
            'bankAccount' => '000123456789',
            'bankCode' => '<b>',
        ], 'bankCode'];
        yield 'an invoice address that is none' => [[
            'invoiceEmail' => 'boekhouding',
        ], 'invoiceEmail'];
        yield 'a payment term over a year' => [[
            'paymentTermDays' => 400,
        ], 'paymentTermDays'];
        yield 'a VAT answer that is no choice' => [[
            'taxStatus' => 'sometimes',
        ], 'taxStatus'];
        yield 'a threshold answer that is no choice' => [[
            'euThreshold' => 'maybe',
        ], 'euThreshold'];
        yield 'a VAT registration in a country without bundled rates' => [[
            'vatRegistrations' => ['US'],
        ], 'vatRegistrations'];
        yield 'a VAT registration in an EU country' => [[
            'vatRegistrations' => ['DE'],
        ], 'vatRegistrations'];
        yield 'VAT registrations that are no list' => [[
            'vatRegistrations' => 'GB',
        ], 'vatRegistrations'];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('refused')]
    public function testRefusesAndNamesTheSetting(array $data, string $property): void
    {
        try {
            self::mapper()->apply(new ShopSettings(), $data);
            self::fail('Expected the settings to be refused.');
        } catch (InvalidShopSettings $exception) {
            self::assertSame($property, $exception->property);
        }
    }

    private static function mapper(): ShopSettingsDataMapper
    {
        $schemes = new PaymentReferenceSchemes(new ServiceLocator([
            CreditorReference::ALIAS => static fn (): CreditorReference => new CreditorReference(),
            BelgianStructuredCommunication::ALIAS => static fn (): BelgianStructuredCommunication => new BelgianStructuredCommunication(),
        ]));

        return new ShopSettingsDataMapper([
            new BusinessSectionMapper(),
            new PaymentSectionMapper($schemes),
            new TaxSectionMapper(),
            new InvoicingSectionMapper(),
        ]);
    }
}

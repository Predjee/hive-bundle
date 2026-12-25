<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Invoicing;

use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Invoicing\Application\Invoice\PayOnInvoice;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceHouseStyle;
use Yiggle\Hive\Invoicing\Application\Layout\StandardInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockCatalogInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockRule;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;
use Yiggle\Hive\Invoicing\Domain\Repository\FormInvoiceSettingsRepositoryInterface;
use Yiggle\Hive\Ordering\Application\PaymentReference\PaymentReferenceSchemes;
use Yiggle\Hive\Ordering\Application\PaymentReference\Scheme\BelgianStructuredCommunication;
use Yiggle\Hive\Ordering\Application\PaymentReference\Scheme\CreditorReference;
use Yiggle\Hive\Ordering\Domain\Model\BillingDetails;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderBuyer;
use Yiggle\Hive\Ordering\Domain\Model\OrderLine;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineAmounts;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineText;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Ordering\Domain\Shop\BankAccount;
use Yiggle\Hive\Shared\Application\File\PublicFilesInterface;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;
use Yiggle\Hive\Shared\Domain\Tax\TaxJurisdiction;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Tax\Domain\Model\CustomerTaxProfile;
use Yiggle\Hive\Tests\Support\Shared\TestBrands;

final class InvoiceFixtures
{
    public static function payOnInvoice(FormInvoiceSettingsRepositoryInterface $invoiceSettings): PayOnInvoice
    {
        return new PayOnInvoice($invoiceSettings, new PaymentReferenceSchemes(new ServiceLocator([
            CreditorReference::ALIAS => static fn (): CreditorReference => new CreditorReference(),
            BelgianStructuredCommunication::ALIAS => static fn (): BelgianStructuredCommunication => new BelgianStructuredCommunication(),
        ])));
    }

    public static function completeShop(): ShopSettings
    {
        $settings = new ShopSettings();
        $settings->changeBusiness($settings->business()->withAddress('Yiggle B.V.', 'Damrak 1', '1012 LG', 'Amsterdam'));
        $settings->changePayment($settings->payment()->withBankAccount(BankAccount::iban('NL91ABNA0417164300')));
        $settings->changeInvoicing($settings->invoicing()->withInvoiceEmail('invoices@example.org'));
        $settings->changeBusiness($settings->business()->withHome(TaxJurisdiction::country('NL'), 'NL123456789B01'));

        return $settings;
    }

    /**
     * Two tickets at 21%, a book at 9% and a discount on the tickets: € 20,00 + € 10,00 − € 2,00.
     */
    public static function order(SubmissionInterface $submission, ?CustomerTaxProfile $customer = null, TaxScheme $scheme = TaxScheme::Origin, BillingDetails $billing = new BillingDetails(), \DateTimeImmutable $placedAt = new \DateTimeImmutable('2027-03-01 10:00'), OrderPaymentMethod $paymentMethod = OrderPaymentMethod::Online): Order
    {
        $standard = new TaxDecision(TaxCategory::Standard, $scheme === TaxScheme::ReverseCharge ? 0 : 210000, TaxJurisdiction::country('NL'), $scheme);
        $reduced = new TaxDecision(TaxCategory::Reduced, $scheme === TaxScheme::ReverseCharge ? 0 : 90000, TaxJurisdiction::country('NL'), $scheme);
        $lines = $scheme === TaxScheme::ReverseCharge
            ? [
                new OrderLine(0, OrderLineKind::Item, new OrderLineText('Ticket'), new OrderLineAmounts(2, 826, false, 1652, 0, 1652), $standard),
                new OrderLine(1, OrderLineKind::Item, new OrderLineText('Book'), new OrderLineAmounts(1, 917, false, 917, 0, 917), $reduced),
            ]
            : [
                new OrderLine(0, OrderLineKind::Item, new OrderLineText('Ticket'), new OrderLineAmounts(2, 1000, true, 1653, 347, 2000), $standard),
                new OrderLine(1, OrderLineKind::Item, new OrderLineText('Book'), new OrderLineAmounts(1, 1000, true, 917, 83, 1000), $reduced),
                new OrderLine(2, OrderLineKind::Discount, new OrderLineText('Discount'), new OrderLineAmounts(1, -200, true, -165, -35, -200), $standard),
            ];

        return new Order(Submission::of($submission), 'EUR', $lines, $placedAt, new OrderBuyer(customer: $customer ?? new CustomerTaxProfile('NL'), billing: $billing, paymentMethod: $paymentMethod));
    }

    /**
     * A version of a layout of its own; persist `getLayout()` to store it.
     */
    public static function layoutVersion(?InvoiceLayoutDefinition $definition = null): InvoiceLayoutVersion
    {
        $now = new \DateTimeImmutable('2027-03-01');

        return new InvoiceLayout('Standard', $now)->saveVersion($definition ?? StandardInvoiceLayout::definition(), null, StandardInvoiceLayout::brand(), self::anyBlock(), null, $now);
    }

    /**
     * @param array<string, string> $colors
     */
    public static function houseStyle(array $colors = []): InvoiceHouseStyle
    {
        return new InvoiceHouseStyle(TestBrands::resolver($colors), new FakeInvoiceLogoSource(), new class() implements PublicFilesInterface {
            #[\Override]
            public function read(string $publicPath, int $maxBytes): ?string
            {
                return null;
            }
        });
    }

    public static function anyBlock(): InvoiceBlockCatalogInterface
    {
        return new class() implements InvoiceBlockCatalogInterface {
            #[\Override]
            public function rule(string $block): InvoiceBlockRule
            {
                return new InvoiceBlockRule($block, InvoiceZone::cases(), false);
            }

            #[\Override]
            public function required(): array
            {
                return [];
            }
        };
    }
}

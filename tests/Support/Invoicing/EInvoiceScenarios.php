<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Invoicing;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;

/**
 * The scenario set every e-invoice format is validated against: domestic and cross-border, every tax category the
 * bundle writes, a seller without tax, a credit note, paid and pay-on-invoice.
 *
 * @phpstan-import-type Seller from InvoiceInterface
 * @phpstan-import-type Customer from InvoiceInterface
 * @phpstan-import-type Line from InvoiceInterface
 */
final class EInvoiceScenarios
{
    /**
     * @return array<string, InvoiceInterface>
     */
    public static function all(): array
    {
        return [
            'nl-nl multi-rate paid' => new ScenarioInvoice(self::dutchSeller(), self::dutchBuyer(), self::multiRate()),
            'nl-nl pay on invoice' => new ScenarioInvoice(self::dutchSeller(), self::dutchBuyer(), self::multiRate(), amountDueMinor: 2800),
            'nl-nl pay to a domestic account' => new ScenarioInvoice([
                ...self::dutchSeller(),
                'iban' => null,
                'bic' => null,
                'accountNumber' => '0417164300',
            ], self::dutchBuyer(), self::multiRate(), amountDueMinor: 2800),
            'nl-be reverse charge' => new ScenarioInvoice(self::dutchSeller(), self::belgianBuyer(), [self::line('Consulting', 2, 10000, 0, 'AE', 0, 'reverse_charge', 'VATEX-EU-AE')]),
            'be-be standard' => new ScenarioInvoice(self::belgianSeller(), self::belgianBuyer(), [self::line('Ticket', 3, 3000, 630, 'S', 210000)]),
            'be-nl intra-community supply' => new ScenarioInvoice(self::belgianSeller(), self::dutchBuyer(), [self::line('Book', 1, 2000, 0, 'K', 0, 'reverse_charge', 'VATEX-EU-IC')]),
            'nl-nl exempt' => new ScenarioInvoice(self::dutchSeller(), self::dutchBuyer(), [self::line('Lesson', 1, 5000, 0, 'E', 0, 'exempt')]),
            'nl-nl zero rate' => new ScenarioInvoice(self::dutchSeller(), self::dutchBuyer(), [self::line('Export packing', 1, 1500, 0, 'Z', 0)]),
            'nl-nl seller without tax' => new ScenarioInvoice([
                ...self::dutchSeller(),
                'chargesTax' => false,
            ], self::dutchBuyer(), [self::line('Workshop', 1, 4000, 0, 'E', 0, 'exempt')], amountDueMinor: 4000),
            'nl-nl credit note' => new ScenarioInvoice(self::dutchSeller(), self::dutchBuyer(), self::negated(self::multiRate()), InvoiceType::CreditNote, creditedInvoiceNumber: '2027-00001'),
        ];
    }

    /**
     * @return Seller
     */
    public static function dutchSeller(): array
    {
        return [
            'companyName' => 'Yiggle B.V.',
            'address' => 'Damrak 1',
            'postalCode' => '1012 LG',
            'city' => 'Amsterdam',
            'country' => 'NL',
            'taxNumber' => 'NL123456789B01',
            'chamberOfCommerceNumber' => '40123456',
            'iban' => 'NL91 ABNA 0417 1643 00',
            'bic' => 'ABNANL2A',
            'email' => 'invoices@example.org',
            'chargesTax' => true,
            'electronicAddress' => '0106:40123456',
        ];
    }

    /**
     * @return Seller
     */
    public static function belgianSeller(): array
    {
        return [
            ...self::dutchSeller(),
            'companyName' => 'Hive BV',
            'address' => 'Grote Markt 1',
            'postalCode' => '1000',
            'city' => 'Brussel',
            'country' => 'BE',
            'taxNumber' => 'BE0412345614',
            'chamberOfCommerceNumber' => null,
            'iban' => 'BE68 5390 0754 7034',
            'bic' => null,
            'electronicAddress' => '0208:0412345614',
        ];
    }

    /**
     * @return Customer
     */
    public static function dutchBuyer(): array
    {
        return [
            'country' => null,
            'business' => true,
            'companyName' => 'Klant BV',
            'taxId' => 'NL987654321B01',
            'name' => 'Ada Jansen',
            'street' => 'Kerkstraat 12',
            'postalCode' => '3511 AB',
            'city' => 'Utrecht',
            'countryCode' => 'NL',
            'reference' => 'PO-4711',
            'chamberOfCommerceNumber' => '30123456',
        ];
    }

    /**
     * @return Customer
     */
    public static function belgianBuyer(): array
    {
        return [
            ...self::dutchBuyer(),
            'country' => 'BE',
            'companyName' => 'Klant NV',
            'taxId' => 'BE 0455.566.636',
            'street' => 'Meir 10',
            'postalCode' => '2000',
            'city' => 'Antwerpen',
            'countryCode' => 'BE',
            'chamberOfCommerceNumber' => null,
        ];
    }

    /**
     * Two tickets at 21%, a book at 9% and a discount on the tickets, prices including tax.
     *
     * @return list<Line>
     */
    public static function multiRate(): array
    {
        return [
            self::line('Ticket', 2, 1653, 347, 'S', 210000),
            self::line('Book', 1, 917, 83, 'S', 90000),
            self::line('Discount', 1, -165, -35, 'S', 210000),
        ];
    }

    /**
     * @return Line
     */
    public static function line(string $label, int $quantity, int $netMinor, int $taxMinor, string $code, int $ratePpm, string $scheme = 'origin', ?string $exemptionReason = null): array
    {
        $grossMinor = $netMinor + $taxMinor;

        return [
            'kind' => 'item',
            'label' => $label,
            'quantity' => $quantity,
            'unitPriceMinor' => intdiv($grossMinor, $quantity),
            'unitPriceIncludesTax' => true,
            'netMinor' => $netMinor,
            'taxMinor' => $taxMinor,
            'grossMinor' => $grossMinor,
            'unitCode' => 'C62',
            'tax' => [
                'category' => 'standard',
                'ratePpm' => $ratePpm,
                'jurisdiction' => 'NL',
                'scheme' => $scheme,
                'name' => 'vat',
                'code' => $code,
                'exemptionReason' => $exemptionReason,
            ],
        ];
    }

    /**
     * @param list<Line> $lines
     *
     * @return list<Line>
     */
    private static function negated(array $lines): array
    {
        return array_map(static fn (array $line): array => [
            ...$line,
            'unitPriceMinor' => -$line['unitPriceMinor'],
            'netMinor' => -$line['netMinor'],
            'taxMinor' => -$line['taxMinor'],
            'grossMinor' => -$line['grossMinor'],
        ], $lines);
    }
}

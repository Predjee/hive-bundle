<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

use Symfony\Component\Intl\Countries;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceBuyerView;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceSellerView;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;

/**
 * The seller and the buyer as an invoice names them, with their countries in the invoice's language.
 *
 * @internal
 * @phpstan-import-type Seller from InvoiceInterface
 * @phpstan-import-type Customer from InvoiceInterface
 */
final readonly class InvoicePartyViews
{
    /**
     * @param Seller $seller
     */
    public function seller(array $seller, string $locale): InvoiceSellerView
    {
        return new InvoiceSellerView(
            companyName: $seller['companyName'],
            address: $seller['address'],
            postalCode: $seller['postalCode'],
            city: $seller['city'],
            countryName: self::country($seller['country'], $locale),
            taxNumber: $seller['chargesTax'] ? $seller['taxNumber'] : null,
            chamberOfCommerceNumber: $seller['chamberOfCommerceNumber'],
            iban: $seller['iban'],
            email: $seller['email'],
            bic: $seller['bic'] ?? null,
            accountNumber: $seller['accountNumber'] ?? null,
            bankCode: $seller['bankCode'] ?? null,
            bankName: $seller['bankName'] ?? null,
        );
    }

    /**
     * @param Customer $customer
     */
    public function buyer(array $customer, string $locale): InvoiceBuyerView
    {
        return new InvoiceBuyerView(
            name: $customer['name'] ?? null,
            companyName: $customer['companyName'],
            street: $customer['street'] ?? null,
            postalCode: $customer['postalCode'] ?? null,
            city: $customer['city'] ?? null,
            countryName: $customer['country'] === null ? null : self::country($customer['country'], $locale),
            taxId: $customer['taxId'],
            reference: $customer['reference'] ?? null,
        );
    }

    private static function country(string $code, string $locale): string
    {
        return Countries::exists($code) ? Countries::getName($code, $locale) : $code;
    }
}

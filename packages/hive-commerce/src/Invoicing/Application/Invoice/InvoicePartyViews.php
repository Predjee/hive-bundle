<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

use Symfony\Component\Intl\Countries;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceAddressView;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceBankView;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceBuyerView;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceSellerView;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Shared\Domain\Joined;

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
            address: new InvoiceAddressView($seller['address'], $seller['postalCode'], $seller['city'], self::country($seller['country'], $locale)),
            taxNumber: $seller['chargesTax'] ? $seller['taxNumber'] : null,
            chamberOfCommerceNumber: $seller['chamberOfCommerceNumber'],
            email: $seller['email'],
            bank: new InvoiceBankView($seller['iban'], $seller['bic'] ?? null, $seller['accountNumber'] ?? null, $seller['bankCode'] ?? null, $seller['bankName'] ?? null),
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
            address: new InvoiceAddressView(
                $customer['street'] ?? null,
                $customer['postalCode'] ?? null,
                $customer['city'] ?? null,
                $customer['country'] === null ? null : self::country($customer['country'], $locale),
            ),
            taxId: $customer['taxId'],
            reference: $customer['reference'] ?? null,
            deliveredTo: self::deliveredTo($customer['delivery'] ?? null, $locale),
        );
    }

    /**
     * @param array{name: ?string, street: ?string, postalCode: ?string, city: ?string, countryCode: ?string}|null $delivery
     */
    private static function deliveredTo(?array $delivery, string $locale): ?string
    {
        return $delivery === null ? null : Joined::with(', ', [
            $delivery['name'],
            $delivery['street'],
            trim($delivery['postalCode'] . ' ' . $delivery['city']),
            $delivery['countryCode'] === null ? null : self::country($delivery['countryCode'], $locale),
        ]);
    }

    private static function country(string $code, string $locale): string
    {
        return Countries::exists($code) ? Countries::getName($code, $locale) : $code;
    }
}

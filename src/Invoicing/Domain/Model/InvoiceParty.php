<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;

/**
 * Seller and customer as the invoice keeps them: copied when it is issued, never read again from the shop or the order.
 * They stay arrays, the shapes `InvoiceInterface` documents for hosts.
 *
 * @phpstan-import-type Seller from InvoiceInterface
 * @phpstan-import-type Customer from InvoiceInterface
 * @internal
 */
final class InvoiceParty
{
    private function __construct()
    {
    }

    /**
     * @return Seller
     */
    public static function seller(ShopSettings $shop): array
    {
        $account = $shop->getBankAccount();

        return [
            'companyName' => $shop->getCompanyName(),
            'address' => $shop->getAddress(),
            'postalCode' => $shop->getPostalCode(),
            'city' => $shop->getCity(),
            'country' => $shop->getCountry(),
            'taxNumber' => $shop->chargesTax() ? $shop->getTaxNumber() : null,
            'chamberOfCommerceNumber' => $shop->getChamberOfCommerceNumber(),
            'iban' => $account?->isIban() === true ? $account->formattedNumber() : null,
            'bic' => $account?->bic,
            'accountNumber' => $account?->accountNumber,
            'bankCode' => $account?->bankCode,
            'bankName' => $account?->bankName,
            'email' => $shop->getInvoiceEmail(),
            'chargesTax' => $shop->chargesTax(),
            'electronicAddress' => $shop->getElectronicAddress()?->toString(),
        ];
    }

    /**
     * @return Customer
     */
    public static function customer(Order $order, ShopSettings $shop): array
    {
        $customer = $order->getCustomer();
        $billing = $order->getBilling();

        return [
            'country' => $customer->country,
            'business' => $customer->business,
            'companyName' => $customer->companyName,
            'taxId' => $customer->taxId,
            'name' => $billing->name,
            'street' => $billing->street,
            'postalCode' => $billing->postalCode ?? $customer->postalCode,
            'city' => $billing->city,
            'countryCode' => $customer->country ?? $shop->getCountry(),
            'reference' => $billing->reference,
        ];
    }
}

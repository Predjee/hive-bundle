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
        $account = $shop->payment()->bankAccount();

        return [
            'companyName' => $shop->business()->companyName(),
            'address' => $shop->business()->address(),
            'postalCode' => $shop->business()->postalCode(),
            'city' => $shop->business()->city(),
            'country' => $shop->business()->country(),
            'taxNumber' => $shop->business()->taxNumber(),
            'chamberOfCommerceNumber' => $shop->business()->chamberOfCommerceNumber(),
            'iban' => $account?->isIban() === true ? $account->formattedNumber() : null,
            'bic' => $account?->bic,
            'accountNumber' => $account?->accountNumber,
            'bankCode' => $account?->bankCode,
            'bankName' => $account?->bankName,
            'email' => $shop->invoicing()->invoiceEmail(),
            'chargesTax' => $shop->tax()->chargesTax(),
            'electronicAddress' => $shop->electronicAddress()?->toString(),
        ];
    }

    /**
     * @return Customer
     */
    public static function customer(Order $order, ShopSettings $shop): array
    {
        $customer = $order->getCustomer();
        $billing = $order->getBilling();
        $delivery = $order->getDeliveryAddress();

        return [
            'country' => $customer->country,
            'business' => $customer->business,
            'companyName' => $customer->companyName,
            'taxId' => $customer->taxId,
            'name' => $billing->name,
            'street' => $billing->street,
            'postalCode' => $billing->postalCode ?? $customer->postalCode,
            'city' => $billing->city,
            'countryCode' => $customer->country ?? $shop->business()->country(),
            'reference' => $billing->reference,
            'chamberOfCommerceNumber' => $billing->chamberOfCommerceNumber,
            'delivery' => $delivery === null ? null : [
                'name' => $delivery->name,
                'street' => $delivery->street,
                'postalCode' => $delivery->postalCode,
                'city' => $delivery->city,
                'countryCode' => $delivery->country,
            ],
        ];
    }
}

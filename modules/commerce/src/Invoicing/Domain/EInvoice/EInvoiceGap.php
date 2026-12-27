<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * Why an invoice cannot go out as an e-invoice.
 *
 * @api
 */
enum EInvoiceGap: string
{
    case SellerAddressIncomplete = 'seller_address_incomplete';
    case SellerElectronicAddressMissing = 'seller_electronic_address_missing';
    case SellerTaxNumberMissing = 'seller_tax_number_missing';
    case BuyerIsConsumer = 'buyer_is_consumer';
    case BuyerAddressIncomplete = 'buyer_address_incomplete';
    case BuyerElectronicAddressMissing = 'buyer_electronic_address_missing';
    case BuyerTaxNumberMissing = 'buyer_tax_number_missing';
    case BuyerReferenceMissing = 'buyer_reference_missing';
    case TaxCategoryUnknown = 'tax_category_unknown';
    case PaymentAccountMissing = 'payment_account_missing';
}

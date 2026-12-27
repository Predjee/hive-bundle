<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\View;

/**
 * The seller as it stood on the invoice when it was issued.
 *
 * @api
 */
final readonly class InvoiceSellerView
{
    public ?string $address;

    public ?string $postalCode;

    public ?string $city;

    public string $countryName;

    public ?string $iban;

    public ?string $bic;

    public ?string $accountNumber;

    public ?string $bankCode;

    public ?string $bankName;

    public function __construct(
        public ?string $companyName,
        InvoiceAddressView $address,
        public ?string $taxNumber,
        public ?string $chamberOfCommerceNumber,
        public ?string $email,
        InvoiceBankView $bank = new InvoiceBankView(),
    ) {
        $this->address = $address->street;
        $this->postalCode = $address->postalCode;
        $this->city = $address->city;
        $this->countryName = $address->countryName ?? '';
        $this->iban = $bank->iban;
        $this->bic = $bank->bic;
        $this->accountNumber = $bank->accountNumber;
        $this->bankCode = $bank->bankCode;
        $this->bankName = $bank->bankName;
    }
}

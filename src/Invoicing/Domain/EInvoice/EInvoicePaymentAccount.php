<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * The account a transfer goes to, with its UNCL 4461 payment means.
 *
 * @api
 */
final readonly class EInvoicePaymentAccount
{
    public const string SEPA_CREDIT_TRANSFER = '58';

    public const string CREDIT_TRANSFER = '30';

    private function __construct(
        public string $meansCode,
        public string $id,
        public ?string $name,
        public ?string $bic,
    ) {
    }

    public static function iban(string $iban, ?string $name, ?string $bic): self
    {
        return new self(self::SEPA_CREDIT_TRANSFER, strtoupper(str_replace(' ', '', $iban)), $name, $bic);
    }

    public static function domestic(string $accountNumber, ?string $name, ?string $bic): self
    {
        return new self(self::CREDIT_TRANSFER, $accountNumber, $name, $bic);
    }
}

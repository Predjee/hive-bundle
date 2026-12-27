<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\PaymentReference\Scheme;

use Yiggle\Hive\Ordering\Application\PaymentReference\AsPaymentReferenceScheme;
use Yiggle\Hive\Ordering\Application\PaymentReference\PaymentReferenceSchemeInterface;

/**
 * For banks without a structured reference: the payer writes the invoice number in the description.
 *
 * @internal
 */
#[AsPaymentReferenceScheme(alias: self::ALIAS)]
final readonly class InvoiceNumberReference implements PaymentReferenceSchemeInterface
{
    public const string ALIAS = 'invoice_number';

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.commerce.payment_reference.invoice_number';
    }

    #[\Override]
    public function reference(string $invoiceNumber): string
    {
        if (trim($invoiceNumber) === '') {
            throw new \InvalidArgumentException('An invoice number is needed as reference.');
        }

        return $invoiceNumber;
    }

    #[\Override]
    public function isValid(string $reference): bool
    {
        return trim($reference) !== '';
    }
}

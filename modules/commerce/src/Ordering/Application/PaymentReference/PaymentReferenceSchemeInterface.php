<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\PaymentReference;

/**
 * How a payer refers to an invoice in a bank transfer, so the seller can match the money to it.
 *
 * A scheme registers with `#[AsPaymentReferenceScheme(alias: '...')]`; the shop settings choose one.
 *
 * @api
 */
interface PaymentReferenceSchemeInterface
{
    /**
     * Translation key (domain `admin`) of the scheme's name in the shop settings.
     */
    public function label(): string;

    /**
     * The reference as the payer writes it in the transfer.
     *
     * @throws \InvalidArgumentException when the invoice number cannot be turned into a reference of this scheme
     */
    public function reference(string $invoiceNumber): string;

    /**
     * Whether a reference a payer wrote is one of this scheme, check digits included.
     */
    public function isValid(string $reference): bool;
}

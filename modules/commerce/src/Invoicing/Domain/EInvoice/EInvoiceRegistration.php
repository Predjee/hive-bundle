<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * How a business is registered: its VAT number and its legal registration, such as a chamber of commerce number.
 * A business may have neither; a consumer has no registration at all.
 *
 * @api
 */
final readonly class EInvoiceRegistration
{
    public function __construct(
        public ?string $vatNumber,
        public ?EInvoiceIdentifier $legalEntity,
    ) {
    }
}

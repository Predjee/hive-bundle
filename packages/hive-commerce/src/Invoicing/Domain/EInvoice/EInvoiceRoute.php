<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * The channel that reaches the buyer and the address it reaches the buyer at.
 *
 * @api
 */
final readonly class EInvoiceRoute
{
    public function __construct(
        public string $channel,
        public EInvoiceIdentifier $recipient,
    ) {
    }
}

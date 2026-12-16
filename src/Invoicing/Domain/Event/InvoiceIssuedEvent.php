<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Event;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;

/**
 * Dispatched synchronously once per invoice, after it is stored.
 *
 * @api
 */
final readonly class InvoiceIssuedEvent
{
    public function __construct(
        public InvoiceInterface $invoice,
    ) {
    }
}

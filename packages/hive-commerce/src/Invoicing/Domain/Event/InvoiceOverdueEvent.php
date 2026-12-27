<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Event;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;

/**
 * The due date passed in the shop's time zone and money is still open. Dispatched synchronously once per invoice, by
 * the daily check, after it is stored.
 *
 * @api
 */
final readonly class InvoiceOverdueEvent
{
    public function __construct(
        public InvoiceInterface $invoice,
    ) {
    }
}

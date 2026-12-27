<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;

/**
 * @api
 *
 * @use-only
 */
interface InvoiceLinkGeneratorInterface
{
    /**
     * Signed and expiring; null when it cannot be built.
     */
    public function generate(InvoiceInterface $invoice): ?string;
}

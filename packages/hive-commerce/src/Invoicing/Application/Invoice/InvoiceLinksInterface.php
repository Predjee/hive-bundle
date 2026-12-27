<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

/**
 * The invoices and credit notes a customer can open.
 *
 * @api
 *
 * @use-only
 */
interface InvoiceLinksInterface
{
    /**
     * @param list<string> $submissionUuids
     *
     * @return array<string, list<InvoiceLink>> by submission
     */
    public function ofSubmissions(array $submissionUuids): array;
}

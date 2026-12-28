<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;

/**
 * @internal
 */
final readonly class InvoiceLinks implements InvoiceLinksInterface
{
    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private InvoiceLinkGeneratorInterface $links,
    ) {
    }

    #[\Override]
    public function ofSubmissions(array $submissionUuids): array
    {
        return array_map(fn (array $invoices): array => array_values(array_filter(array_map($this->link(...), $invoices))), $this->invoices->forSubmissions($submissionUuids));
    }

    private function link(InvoiceInterface $invoice): ?InvoiceLink
    {
        $url = $this->links->generate($invoice);

        return $url === null ? null : new InvoiceLink($invoice->getNumber(), $url, $invoice->getType() === InvoiceType::CreditNote);
    }
}

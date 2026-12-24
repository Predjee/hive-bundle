<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\InvoiceList;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;

/**
 * The invoice list's read model. A status that depends on payments is decided by the domain, so the list asks first
 * for the invoices whose order still counts received money, and pages the rest by the ids that turned out open.
 *
 * @internal
 */
interface InvoiceListQueryInterface
{
    /**
     * Invoices within the criteria that are not credited and whose order may still have money open.
     *
     * @return list<InvoiceInterface>
     */
    public function openCandidates(InvoiceListCriteria $criteria): array;

    /**
     * Newest first.
     *
     * @param list<string> $openIds    invoices the domain found open
     * @param list<string> $overdueIds invoices the domain found overdue
     *
     * @return array{rows: list<array{invoice: InvoiceInterface, form: string, credited: bool}>, total: int}
     */
    public function page(InvoiceListCriteria $criteria, array $openIds, array $overdueIds, int $page, int $limit): array;

    /**
     * @param list<string> $openIds
     * @param list<string> $overdueIds
     */
    public function count(InvoiceListCriteria $criteria, array $openIds, array $overdueIds): int;

    /**
     * The forms with an invoice, by title, to filter on; forms the editor may not see are left out.
     *
     * @param list<string> $deniedForms
     *
     * @return list<array{id: string, title: string}>
     */
    public function forms(array $deniedForms): array;
}

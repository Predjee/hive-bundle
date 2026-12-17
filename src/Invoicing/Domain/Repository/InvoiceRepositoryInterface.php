<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Repository;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * @internal
 */
interface InvoiceRepositoryInterface
{
    public function find(string $id): ?InvoiceInterface;

    /**
     * The invoice or credit note issued last.
     */
    public function latest(): ?InvoiceInterface;

    /**
     * @return list<InvoiceInterface> oldest first
     */
    public function forOrder(OrderInterface $order): array;

    public function findByIssueKey(OrderInterface $order, string $issueKey): ?InvoiceInterface;

    /**
     * @param list<string> $submissionUuids
     * @return array<string, list<InvoiceInterface>> per submission uuid, oldest first; submissions without one are left out
     */
    public function forSubmissions(array $submissionUuids): array;

    public function existForForm(string $formUuid): bool;

    /**
     * @return array<string, int> invoices and credit notes per layout version id; versions without one are left out
     */
    public function countPerLayoutVersion(): array;

    /**
     * In one transaction: a failure gives the number back, so numbers never repeat or skip.
     *
     * @param \Closure(int): InvoiceInterface $create receives the sequence number
     */
    public function issueNumbered(string $series, int $year, \Closure $create): InvoiceInterface;
}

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
     * The invoice or credit note issued last for a form not among the denied ones.
     *
     * @param list<string> $deniedForms form uuids
     */
    public function latest(array $deniedForms): ?InvoiceInterface;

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
     * Whether an invoice of the form was issued before the money came in, so it asks for payment by a due date.
     */
    public function existAskingPaymentForForm(string $formUuid): bool;

    /**
     * @return list<InvoiceInterface> the form's invoices overdue on the seller's day, oldest due date first
     */
    public function overdueOfForm(string $formUuid, \DateTimeImmutable $sellerDay): array;

    /**
     * @return list<InvoiceInterface> invoices of every form overdue on the seller's day
     */
    public function overdueOn(\DateTimeImmutable $sellerDay): array;

    /**
     * @return list<InvoiceInterface> invoices of every form overdue on the seller's day and not told yet
     */
    public function overdueNotNoticed(\DateTimeImmutable $sellerDay): array;

    public function save(InvoiceInterface $invoice): void;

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

    /**
     * The last number given in a series, 0 as the year when it does not start again each year; 0 before the first.
     */
    public function lastSequence(string $series, int $year): int;
}

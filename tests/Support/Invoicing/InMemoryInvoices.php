<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Invoicing;

use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

final class InMemoryInvoices implements InvoiceRepositoryInterface
{
    /**
     * @var list<InvoiceInterface>
     */
    public array $issued = [];

    /**
     * @var array<string, int> last number per series and year
     */
    private array $sequences = [];

    #[\Override]
    public function find(string $id): ?InvoiceInterface
    {
        foreach ($this->issued as $invoice) {
            if ($invoice->getId() === $id) {
                return $invoice;
            }
        }

        return null;
    }

    #[\Override]
    public function latest(array $deniedForms): ?InvoiceInterface
    {
        $visible = array_filter($this->issued, static fn (InvoiceInterface $invoice): bool => ! \in_array($invoice->getOrder()?->getSubmission()->getForm()->getUuid(), $deniedForms, true));

        return $visible === [] ? null : $visible[array_key_last($visible)];
    }

    #[\Override]
    public function forOrder(OrderInterface $order): array
    {
        return array_values(array_filter($this->issued, static fn (InvoiceInterface $invoice): bool => $invoice->getOrder() === $order));
    }

    #[\Override]
    public function findByIssueKey(OrderInterface $order, string $issueKey): ?InvoiceInterface
    {
        foreach ($this->forOrder($order) as $invoice) {
            if ($invoice->getIssueKey() === $issueKey) {
                return $invoice;
            }
        }

        return null;
    }

    #[\Override]
    public function forSubmissions(array $submissionUuids): array
    {
        $invoices = [];
        foreach ($this->issued as $invoice) {
            $uuid = $invoice->getOrder()?->getSubmission()->getUuid();
            if ($uuid !== null && \in_array($uuid, $submissionUuids, true)) {
                $invoices[$uuid][] = $invoice;
            }
        }

        return $invoices;
    }

    #[\Override]
    public function existForForm(string $formUuid): bool
    {
        return array_any($this->issued, fn (InvoiceInterface $invoice): bool => $invoice->getOrder()?->getSubmission()->getForm()->getUuid() === $formUuid);
    }

    #[\Override]
    public function existAskingPaymentForForm(string $formUuid): bool
    {
        return array_any($this->ofForm($formUuid), static fn (InvoiceInterface $invoice): bool => $invoice->getAmountDueMinor() > 0);
    }

    #[\Override]
    public function overdueOfForm(string $formUuid, \DateTimeImmutable $sellerDay): array
    {
        $overdue = array_values(array_filter($this->ofForm($formUuid), static fn (InvoiceInterface $invoice): bool => $invoice->isOverdueOn($sellerDay)));
        usort($overdue, static fn (InvoiceInterface $a, InvoiceInterface $b): int => $a->getDueDate() <=> $b->getDueDate());

        return $overdue;
    }

    /**
     * @var list<InvoiceInterface>
     */
    public array $saved = [];

    /**
     * Leaves the marker to the invoice, so a test sees its own rule tell it once.
     */
    #[\Override]
    public function overdueOn(\DateTimeImmutable $sellerDay): array
    {
        return array_values(array_filter($this->issued, static fn (InvoiceInterface $invoice): bool => $invoice->isOverdueOn($sellerDay)));
    }

    #[\Override]
    public function overdueNotNoticed(\DateTimeImmutable $sellerDay): array
    {
        return array_values(array_filter($this->issued, static fn (InvoiceInterface $invoice): bool => $invoice->isOverdueOn($sellerDay)));
    }

    #[\Override]
    public function save(InvoiceInterface $invoice): void
    {
        $this->saved[] = $invoice;
    }

    /**
     * @return list<InvoiceInterface>
     */
    private function ofForm(string $formUuid): array
    {
        return array_values(array_filter($this->issued, static fn (InvoiceInterface $invoice): bool => $invoice->getOrder()?->getSubmission()->getForm()->getUuid() === $formUuid));
    }

    #[\Override]
    public function countPerLayoutVersion(): array
    {
        $counts = [];
        foreach ($this->issued as $invoice) {
            $version = Invoice::of($invoice)->getLayoutVersion()->getId();
            $counts[$version] = ($counts[$version] ?? 0) + 1;
        }

        return $counts;
    }

    #[\Override]
    public function issueNumbered(string $series, int $year, \Closure $create): InvoiceInterface
    {
        $key = $series . '|' . $year;
        $next = ($this->sequences[$key] ?? 0) + 1;
        $invoice = $create($next);
        $this->sequences[$key] = $next;
        $this->issued[] = $invoice;

        return $invoice;
    }

    #[\Override]
    public function lastSequence(string $series, int $year): int
    {
        return 0;
    }
}

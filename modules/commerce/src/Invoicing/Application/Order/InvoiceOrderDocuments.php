<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Order;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceIssuer;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Repository\FormInvoiceSettingsRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Ordering\Application\Order\OrderDocumentsInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * @internal
 */
final readonly class InvoiceOrderDocuments implements OrderDocumentsInterface
{
    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private FormInvoiceSettingsRepositoryInterface $settings,
        private InvoiceIssuer $issuer,
    ) {
    }

    #[\Override]
    public function hasInvoice(OrderInterface $order): bool
    {
        return $this->invoices->findByIssueKey($order, Invoice::INVOICE_KEY) !== null;
    }

    #[\Override]
    public function hasInvoiceForPayment(OrderInterface $order): bool
    {
        return $this->invoices->findByIssueKey($order, Invoice::INVOICE_KEY)?->getAmountDueMinor() === 0;
    }

    #[\Override]
    public function sendsInvoices(FormInterface $form): bool
    {
        return $this->settings->modeOf($form)->sendsInvoices();
    }

    #[\Override]
    public function invoicesOnPayment(FormInterface $form): bool
    {
        return $this->issuer->invoicesOnPayment($form);
    }

    #[\Override]
    public function anyFormSendsInvoices(): bool
    {
        return $this->settings->anySendsInvoices();
    }

    #[\Override]
    public function dueDate(OrderInterface $order): ?\DateTimeImmutable
    {
        return $this->invoices->findByIssueKey($order, Invoice::INVOICE_KEY)?->getDueDate();
    }

    #[\Override]
    public function nextInvoiceSequence(?int $year): int
    {
        return $this->invoices->lastSequence(Invoice::SERIES, $year ?? 0) + 1;
    }
}

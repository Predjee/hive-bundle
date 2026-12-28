<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;

/**
 * The invoice of an order that can still be replaced by a better one.
 *
 * @internal
 */
final readonly class CorrectableInvoice
{
    public function __construct(
        private InvoiceRepositoryInterface $invoices,
    ) {
    }

    /**
     * Null once something of it was credited: then a new invoice for the whole would say too much.
     */
    public function of(OrderInterface $order): ?InvoiceInterface
    {
        $invoice = \in_array($order->getState(), [OrderState::Placed, OrderState::Paid], true) ? $this->invoices->findByIssueKey($order, Invoice::INVOICE_KEY) : null;
        $isCredited = $invoice !== null && array_any(
            $this->invoices->forOrder($order),
            static fn (InvoiceInterface $document): bool => $document->getType() === InvoiceType::CreditNote && $document->getCreditedInvoiceNumber() === $invoice->getNumber(),
        );

        return $isCredited ? null : $invoice;
    }
}

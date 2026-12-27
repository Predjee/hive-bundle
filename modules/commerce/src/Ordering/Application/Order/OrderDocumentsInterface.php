<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Order;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * What ordering needs to know about the documents of an order, answered by the invoicing context. Absent when that
 * context is not loaded: then no order has documents.
 *
 * @internal
 */
interface OrderDocumentsInterface
{
    public function hasInvoice(OrderInterface $order): bool;

    /**
     * An invoice issued because the money came in, which taking the payment back would leave wrong.
     */
    public function hasInvoiceForPayment(OrderInterface $order): bool;

    /**
     * The form answers "Send an invoice?" with yes, whether or not the business details allow one yet.
     */
    public function sendsInvoices(FormInterface $form): bool;

    /**
     * A payment of the form issues an invoice now: it sends them and the business details are complete.
     */
    public function invoicesOnPayment(FormInterface $form): bool;

    public function anyFormSendsInvoices(): bool;

    /**
     * The day the order's invoice asks the money by; null without an invoice that asks for it.
     */
    public function dueDate(OrderInterface $order): ?\DateTimeImmutable;

    /**
     * The sequence number the next invoice gets, counted per year or not at all; it is not taken yet.
     */
    public function nextInvoiceSequence(?int $year): int;
}

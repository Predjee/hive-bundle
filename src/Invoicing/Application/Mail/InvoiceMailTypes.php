<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Mail;

use Yiggle\Hive\Form\Domain\Mail\LifecycleMailTypeInterface;
use Yiggle\Hive\Invoicing\Domain\Mail\InvoiceMailType;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Notification\Application\Mail\Type\LifecycleMailTypeProviderInterface;
use Yiggle\Hive\Ordering\Application\Shop\SellerCalendar;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * A reminder still goes out only while the invoice is overdue, so money received or an order cancelled after the run
 * stops it.
 *
 * @internal
 */
final readonly class InvoiceMailTypes implements LifecycleMailTypeProviderInterface
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private InvoiceRepositoryInterface $invoices,
        private SellerCalendar $calendar,
    ) {
    }

    #[\Override]
    public function mailTypes(): iterable
    {
        return InvoiceMailType::cases();
    }

    #[\Override]
    public function appliesToSubmission(LifecycleMailTypeInterface $type, SubmissionInterface $submission): bool
    {
        if ($type === InvoiceMailType::EInvoiceByMail) {
            return true;
        }
        if ($type !== InvoiceMailType::InvoiceReminder) {
            return false;
        }
        $order = $this->orders->findBySubmission($submission);
        $invoice = $order === null ? null : $this->invoices->findByIssueKey($order, Invoice::INVOICE_KEY);

        return $invoice !== null && $invoice->isOverdueOn($this->calendar->today());
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Webhook;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Notification\Application\Webhook\Payload\WebhookPayloadContributorInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The latest of each; null when none was issued. Due date and open amount only for an invoice that asks for payment.
 *
 * @internal
 */
final readonly class InvoiceWebhookFields implements WebhookPayloadContributorInterface
{
    public function __construct(
        private InvoiceRepositoryInterface $invoices,
    ) {
    }

    #[\Override]
    public function submissionFields(SubmissionInterface $submission): array
    {
        $latest = [
            InvoiceType::Invoice->value => null,
            InvoiceType::CreditNote->value => null,
        ];
        foreach ($this->invoices->forSubmissions([$submission->getUuid()])[$submission->getUuid()] ?? [] as $invoice) {
            $latest[$invoice->getType()->value] = $invoice;
        }
        $invoice = $latest[InvoiceType::Invoice->value];
        $asksPayment = $invoice !== null && $invoice->getAmountDueMinor() > 0;

        return [
            'invoiceNumber' => $invoice?->getNumber(),
            'creditNoteNumber' => $latest[InvoiceType::CreditNote->value]?->getNumber(),
            'dueDate' => $asksPayment ? $invoice->getDueDate()?->format('Y-m-d') : null,
            'amountOpenMinor' => $asksPayment ? $invoice->getOrder()?->getOpenAmount()->minor : null,
        ];
    }

    #[\Override]
    public function sections(SubmissionInterface $submission): array
    {
        return [];
    }
}

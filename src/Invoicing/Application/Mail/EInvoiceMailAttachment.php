<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Mail;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Application\EInvoice\EInvoiceFiles;
use Yiggle\Hive\Invoicing\Domain\Mail\InvoiceMailType;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Invoicing\Domain\Repository\EInvoiceDeliveryRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailFile;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\MailAttachmentProviderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * A business buyer gets the e-invoice with the mail that links its invoice, and with the status mail that links a
 * credit note, so its accounting package can read it; not when a network takes it, or the buyer would book it twice.
 * When no network took one after all, the mail that follows carries it.
 *
 * @internal
 */
final readonly class EInvoiceMailAttachment implements MailAttachmentProviderInterface
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private InvoiceRepositoryInterface $invoices,
        private EInvoiceFiles $files,
        private FormLocaleInterface $locale,
        private EInvoiceDeliveryRepositoryInterface $deliveries,
    ) {
    }

    #[\Override]
    public function attachments(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $document = $statusMail?->type === InvoiceMailType::EInvoiceByMail
            ? $this->fallenBack($submission, $statusMail->occurrence)
            : $this->linked($submission, $statusMail !== null);
        if ($document === null || ! $this->goesByMail($document)) {
            return [];
        }
        $ubl = $this->files->ubl($document, $this->locale->of($form));

        return $ubl === null ? [] : [new MailFile($ubl->content, $ubl->filename, $ubl->mimeType)];
    }

    /**
     * Decided when the document was issued; without a delivery no network was asked.
     */
    private function goesByMail(InvoiceInterface $document): bool
    {
        return $this->deliveries->forInvoice($document->getId())?->isByMail() ?? true;
    }

    private function fallenBack(SubmissionInterface $submission, ?string $deliveryId): ?InvoiceInterface
    {
        $delivery = ctype_digit($deliveryId ?? '') ? $this->deliveries->byId((int) $deliveryId) : null;
        $document = $delivery === null ? null : $this->invoices->find($delivery->invoiceId());

        return $document?->getOrder()?->getSubmission()->getUuid() === $submission->getUuid() ? $document : null;
    }

    /**
     * The same document the mail links to.
     */
    private function linked(SubmissionInterface $submission, bool $statusMail): ?InvoiceInterface
    {
        $order = $this->orders->findBySubmission($submission);
        if ($order === null) {
            return null;
        }
        if (! $statusMail) {
            $invoice = $this->invoices->findByIssueKey($order, Invoice::INVOICE_KEY);

            return $invoice?->getType() === InvoiceType::Invoice ? $invoice : null;
        }
        $creditNotes = array_filter($this->invoices->forOrder($order), static fn (InvoiceInterface $document): bool => $document->getType() === InvoiceType::CreditNote);

        return $creditNotes === [] ? null : end($creditNotes);
    }
}

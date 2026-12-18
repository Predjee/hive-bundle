<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Mail;

use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Application\EInvoice\EInvoiceFiles;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailFile;
use Yiggle\Hive\Notification\Application\Mail\Port\MailAttachmentProviderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * A business buyer gets the e-invoice with the mail that links its invoice, and with the status mail that links a
 * credit note, so its accounting package can read it.
 *
 * @internal
 */
final readonly class EInvoiceMailAttachment implements MailAttachmentProviderInterface
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private InvoiceRepositoryInterface $invoices,
        private EInvoiceFiles $files,
        private FormLocale $locale,
    ) {
    }

    #[\Override]
    public function attachments(FormInterface $form, SubmissionInterface $submission, bool $statusMail): array
    {
        $document = $this->document($submission, $statusMail);
        $ubl = $document === null ? null : $this->files->ubl($document, $this->locale->of($form));

        return $ubl === null ? [] : [new MailFile($ubl->content, $ubl->filename, $ubl->mimeType)];
    }

    /**
     * The same document the mail links to.
     */
    private function document(SubmissionInterface $submission, bool $statusMail): ?InvoiceInterface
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

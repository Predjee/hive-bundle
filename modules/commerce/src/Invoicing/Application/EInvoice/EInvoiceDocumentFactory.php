<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceRendererInterface;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceAttachment;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDocument;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceHeader;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceLine;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceLines;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceParty;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoicePayment;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoicePaymentAccount;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceTaxSubtotal;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceLines;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceTaxCategory;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;

/**
 * Builds the e-invoice from the invoice as it was issued, with the PDF the customer gets as its copy.
 *
 * @phpstan-import-type Line from InvoiceInterface
 * @phpstan-import-type TaxRow from InvoiceInterface
 * @internal
 */
final readonly class EInvoiceDocumentFactory
{
    private const string DOMAIN = 'yiggle_hive';

    private const string PDF = 'application/pdf';

    public function __construct(
        private InvoiceRendererInterface $renderer,
        private TranslatorInterface $translator,
    ) {
    }

    public function create(InvoiceInterface $invoice, string $locale): EInvoiceDocument
    {
        return $this->build($invoice, $locale, $this->copy($invoice, $locale));
    }

    /**
     * Enough to tell what is missing, without rendering the PDF.
     */
    public function withoutCopy(InvoiceInterface $invoice, string $locale): EInvoiceDocument
    {
        return $this->build($invoice, $locale, null);
    }

    private function build(InvoiceInterface $invoice, string $locale, ?EInvoiceAttachment $copy): EInvoiceDocument
    {
        $creditNote = $invoice->getType() === InvoiceType::CreditNote;
        $sign = $creditNote ? -1 : 1;
        $lines = new EInvoiceLines(
            array_map(static fn (array $line): EInvoiceLine => self::line($line, $sign), $invoice->getLines()),
            $this->subtotals($invoice, $sign, $locale),
        );

        return new EInvoiceDocument(
            header: self::header($invoice),
            seller: EInvoiceParty::seller($invoice->getSeller()),
            buyer: EInvoiceParty::buyer($invoice->getCustomer()),
            lines: $lines,
            payment: $creditNote ? null : self::payment($invoice),
            copy: $copy,
        );
    }

    private static function header(InvoiceInterface $invoice): EInvoiceHeader
    {
        if ($invoice->getType() === InvoiceType::CreditNote) {
            $credited = $invoice->getCreditedInvoiceNumber() ?? throw new \LogicException('A credit note corrects an invoice.');

            return EInvoiceHeader::creditNote($invoice->getNumber(), $credited, $invoice->getIssueDate(), $invoice->getCurrency(), self::buyerReference($invoice));
        }

        return EInvoiceHeader::invoice($invoice->getNumber(), $invoice->getIssueDate(), $invoice->getCurrency(), self::buyerReference($invoice));
    }

    /**
     * @param Line $line
     */
    private static function line(array $line, int $sign): EInvoiceLine
    {
        return EInvoiceLine::of(
            $line['label'],
            $line['quantity'],
            $line['unitCode'] ?? InvoiceLines::UNIT_CODE,
            $sign * $line['netMinor'],
            $line['tax']['code'] ?? null,
            $line['tax']['ratePpm'] ?? 0,
        );
    }

    /**
     * One per category and rate.
     *
     * @return list<EInvoiceTaxSubtotal>
     */
    private function subtotals(InvoiceInterface $invoice, int $sign, string $locale): array
    {
        $subtotals = [];
        foreach ($invoice->getTaxBreakdown() as $row) {
            $category = $row['code'] ?? null;
            if ($category === null) {
                continue;
            }
            $key = $category . '|' . $row['ratePpm'];
            $subtotals[$key] = ($subtotals[$key] ?? new EInvoiceTaxSubtotal(
                $category,
                $row['ratePpm'],
                0,
                0,
                $row['exemptionReason'] ?? null,
                $category === InvoiceTaxCategory::Exempt->value ? $this->exemptionReason($invoice, $row, $locale) : null,
            ))->plus($sign * $row['netMinor'], $sign * $row['taxMinor']);
        }

        return array_values($subtotals);
    }

    /**
     * The sentence the PDF prints: a seller who charges no tax says so; otherwise the price is exempt.
     *
     * @param TaxRow $row
     */
    private function exemptionReason(InvoiceInterface $invoice, array $row, string $locale): string
    {
        if (! $invoice->getSeller()['chargesTax']) {
            return $this->translator->trans('yiggle_hive.commerce.invoice.no_vat', [], self::DOMAIN, $locale);
        }

        return $this->translator->trans('yiggle_hive.commerce.invoice.exempt', [
            '%tax%' => $this->translator->trans('yiggle_hive.tax.in_sentence.' . $row['name'], [], self::DOMAIN, $locale),
        ], self::DOMAIN, $locale);
    }

    /**
     * The buyer's own reference, or else the order's, so the buyer can match it.
     */
    private static function buyerReference(InvoiceInterface $invoice): ?string
    {
        $reference = trim($invoice->getCustomer()['reference'] ?? '');

        return $reference !== '' ? $reference : $invoice->getOrder()?->getSubmission()->getReference();
    }

    private static function payment(InvoiceInterface $invoice): ?EInvoicePayment
    {
        $dueDate = $invoice->getDueDate();
        $reference = $invoice->getPaymentReference();
        $amount = $invoice->getAmountDueMinor();
        if ($amount <= 0 || $dueDate === null || $reference === null) {
            return null;
        }
        $seller = $invoice->getSeller();
        $accountNumber = $seller['accountNumber'] ?? null;

        $account = match (true) {
            $seller['iban'] !== null => EInvoicePaymentAccount::iban($seller['iban'], $seller['companyName'], $seller['bic'] ?? null),
            $accountNumber !== null => EInvoicePaymentAccount::domestic($accountNumber, $seller['companyName'], $seller['bic'] ?? null),
            default => null,
        };

        return new EInvoicePayment($amount, $dueDate, $reference, $account);
    }

    /**
     * Only a PDF travels along; a host renderer that writes another format sends none.
     */
    private function copy(InvoiceInterface $invoice, string $locale): ?EInvoiceAttachment
    {
        $rendered = $this->renderer->render($invoice, $locale);
        if ($rendered->mimeType !== self::PDF) {
            return null;
        }

        return new EInvoiceAttachment($rendered->content, self::PDF, $rendered->filename, $this->translator->trans('yiggle_hive.commerce.invoice.pdf_copy', [
            '%number%' => $invoice->getNumber(),
        ], self::DOMAIN, $locale));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Export;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Submission\Application\Export\ExportAmount;
use Yiggle\Hive\Submission\Application\Export\SubmissionExportColumnsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The invoice numbers on forms that issued an invoice, and what an invoice issued before the money came in asks for
 * on forms that have one. One provider, so a batch loads its invoices once.
 *
 * @internal
 */
final readonly class InvoiceExportColumns implements SubmissionExportColumnsInterface
{
    private const string DOMAIN = 'yiggle_hive';

    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function headers(FormInterface $form): array
    {
        if (! $this->invoices->existForForm($form->getUuid())) {
            return [];
        }

        return $this->invoices->existAskingPaymentForForm($form->getUuid())
            ? [...$this->numberHeaders(), ...$this->paymentRequestHeaders()]
            : $this->numberHeaders();
    }

    /**
     * Payment request cells only on rows whose invoice asks for payment: such an invoice means headers() returned
     * those columns, and the exporter leaves other rows empty.
     */
    #[\Override]
    public function cells(FormInterface $form, array $submissions): array
    {
        if ($submissions === [] || ! $this->invoices->existForForm($form->getUuid())) {
            return [];
        }
        $uuids = array_map(static fn (SubmissionInterface $submission): string => $submission->getUuid(), $submissions);
        $invoices = $this->invoices->forSubmissions($uuids);
        [$invoiceHeader, $creditNoteHeader] = $this->numberHeaders();

        $cells = [];
        foreach ($uuids as $uuid) {
            $documents = $invoices[$uuid] ?? [];
            $cells[$uuid] = [
                $invoiceHeader => self::numbers($documents, InvoiceType::Invoice),
                $creditNoteHeader => self::numbers($documents, InvoiceType::CreditNote),
                ...$this->paymentRequestCells($documents),
            ];
        }

        return $cells;
    }

    /**
     * @param list<InvoiceInterface> $documents
     * @return array<string, string>
     */
    private function paymentRequestCells(array $documents): array
    {
        $request = array_find($documents, static fn (InvoiceInterface $document): bool => $document->getAmountDueMinor() > 0);
        if ($request === null) {
            return [];
        }
        [$dueDateHeader, $referenceHeader, $openHeader] = $this->paymentRequestHeaders();
        $open = $request->getOrder()?->getOpenAmount();

        return [
            $dueDateHeader => $request->getDueDate()?->format('Y-m-d') ?? '',
            $referenceHeader => $request->getPaymentReference() ?? '',
            $openHeader => $open === null ? '' : new ExportAmount($open->minor, Currency::of($open->currency))->format(),
        ];
    }

    /**
     * @param list<InvoiceInterface> $documents
     */
    private static function numbers(array $documents, InvoiceType $type): string
    {
        $numbers = [];
        foreach ($documents as $document) {
            if ($document->getType() === $type) {
                $numbers[] = $document->getNumber();
            }
        }

        return implode(', ', $numbers);
    }

    /**
     * @return array{string, string}
     */
    private function numberHeaders(): array
    {
        return [
            $this->translator->trans(self::DOMAIN . '.commerce.csv.invoice_number', [], self::DOMAIN),
            $this->translator->trans(self::DOMAIN . '.commerce.csv.credit_note_number', [], self::DOMAIN),
        ];
    }

    /**
     * @return array{string, string, string}
     */
    private function paymentRequestHeaders(): array
    {
        return [
            $this->translator->trans(self::DOMAIN . '.commerce.csv.due_date', [], self::DOMAIN),
            $this->translator->trans(self::DOMAIN . '.commerce.csv.payment_reference', [], self::DOMAIN),
            $this->translator->trans(self::DOMAIN . '.commerce.csv.amount_open', [], self::DOMAIN),
        ];
    }
}

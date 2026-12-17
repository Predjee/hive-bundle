<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Export;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Submission\Application\Export\ExportAmount;
use Yiggle\Hive\Submission\Application\Export\SubmissionExportColumnsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What an invoice issued before the money came in asks for, and what is still open. Only for forms with such an
 * invoice.
 *
 * @internal
 */
final readonly class PaymentRequestExportColumns implements SubmissionExportColumnsInterface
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
        return $this->invoices->existAskingPaymentForForm($form->getUuid()) ? $this->columnHeaders() : [];
    }

    #[\Override]
    public function cells(FormInterface $form, array $submissions): array
    {
        if ($submissions === [] || ! $this->invoices->existAskingPaymentForForm($form->getUuid())) {
            return [];
        }
        $uuids = array_map(static fn (SubmissionInterface $submission): string => $submission->getUuid(), $submissions);
        $invoices = $this->invoices->forSubmissions($uuids);
        [$dueDateHeader, $referenceHeader, $openHeader] = $this->columnHeaders();

        $cells = [];
        foreach ($uuids as $uuid) {
            $request = self::askingPayment($invoices[$uuid] ?? []);
            $open = $request?->getOrder()?->getOpenAmount();
            $cells[$uuid] = [
                $dueDateHeader => $request?->getDueDate()?->format('Y-m-d') ?? '',
                $referenceHeader => $request?->getPaymentReference() ?? '',
                $openHeader => $open === null ? '' : new ExportAmount($open->minor, Currency::of($open->currency))->format(),
            ];
        }

        return $cells;
    }

    /**
     * @param list<InvoiceInterface> $documents
     */
    private static function askingPayment(array $documents): ?InvoiceInterface
    {
        return array_find($documents, static fn (InvoiceInterface $document): bool => $document->getAmountDueMinor() > 0);
    }

    /**
     * @return array{string, string, string}
     */
    private function columnHeaders(): array
    {
        return [
            $this->translator->trans(self::DOMAIN . '.commerce.csv.due_date', [], self::DOMAIN),
            $this->translator->trans(self::DOMAIN . '.commerce.csv.payment_reference', [], self::DOMAIN),
            $this->translator->trans(self::DOMAIN . '.commerce.csv.amount_open', [], self::DOMAIN),
        ];
    }
}

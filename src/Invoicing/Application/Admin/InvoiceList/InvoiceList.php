<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\InvoiceList;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\EInvoiceDeliveryRepositoryInterface;
use Yiggle\Hive\Ordering\Application\Shop\SellerCalendar;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;

/**
 * The rows of the *Invoices* list, read-only: an issued invoice never changes.
 *
 * @internal
 */
final readonly class InvoiceList
{
    private const string LABEL = 'yiggle_hive.commerce.invoices.';

    public function __construct(
        private InvoiceListQueryInterface $query,
        private SellerCalendar $calendar,
        private MoneyFormatter $money,
        private TranslatorInterface $translator,
        private EInvoiceDeliveryRepositoryInterface $deliveries,
    ) {
    }

    /**
     * @return array{rows: list<array<string, string|null>>, total: int}
     */
    public function page(InvoiceListCriteria $criteria, int $page, int $limit, string $locale): array
    {
        $today = $this->calendar->today();
        $open = [];
        $overdue = [];
        foreach ($this->query->openCandidates($criteria) as $invoice) {
            $status = InvoiceListStatus::of($invoice, false, $today);
            match ($status) {
                InvoiceListStatus::Open => $open[] = $invoice->getId(),
                InvoiceListStatus::Overdue => $overdue[] = $invoice->getId(),
                default => null,
            };
        }

        $result = $this->query->page($criteria, $open, $overdue, $page, $limit);
        $deliveries = $this->deliveries->statusesOf(array_map(static fn (array $row): string => $row['invoice']->getId(), $result['rows']));

        return [
            'rows' => array_map(
                fn (array $row): array => [
                    ...$this->row($row['invoice'], $row['form'], InvoiceListStatus::of($row['invoice'], $row['credited'], $today), $locale),
                    'eInvoice' => $this->deliveryLabel($deliveries[$row['invoice']->getId()] ?? null, $locale),
                ],
                $result['rows'],
            ),
            'total' => $result['total'],
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function row(InvoiceInterface $invoice, string $form, ?InvoiceListStatus $status, string $locale): array
    {
        $customer = $invoice->getCustomer();
        $currency = $invoice->getCurrency();
        $open = $status === InvoiceListStatus::Open || $status === InvoiceListStatus::Overdue ? $invoice->getOrder()?->getOpenAmount()->minor : null;

        return [
            'id' => $invoice->getId(),
            'number' => $invoice->getNumber(),
            'kind' => $this->translator->trans(self::LABEL . 'kind.' . $invoice->getType()->value, [], 'admin', $locale),
            'issuedAt' => $invoice->getIssueDate()->format('Y-m-d'),
            'customer' => $customer['companyName'] ?? $customer['name'] ?? null,
            'form' => $form,
            'amount' => $this->money->format($invoice->getTotalMinor(), $currency, $locale),
            'amountOpen' => $open === null ? null : $this->money->format($open, $currency, $locale),
            'dueDate' => $invoice->getDueDate()?->format('Y-m-d'),
            'status' => $status === null ? null : $this->translator->trans($status->label(), [], 'admin', $locale),
        ];
    }

    private function deliveryLabel(?EInvoiceDeliveryStatus $status, string $locale): ?string
    {
        return $status === null ? null : $this->translator->trans(self::LABEL . 'e_invoice.' . $status->value, [], 'admin', $locale);
    }
}

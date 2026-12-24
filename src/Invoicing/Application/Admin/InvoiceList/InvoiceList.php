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
     * The page of `$view` and the count of every view, all within the editor's search and filters.
     *
     * @return array{rows: list<array<string, string|null>>, total: int, counts: list<array{key: string, label: string, count: int}>}
     */
    public function page(InvoiceListCriteria $criteria, InvoiceListView $view, int $page, int $limit, string $locale): array
    {
        $today = $this->calendar->today();
        [$open, $overdue] = $this->openAndOverdue($criteria, $today);
        $result = $this->query->page($criteria->in($view), $open, $overdue, $page, $limit);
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
            'counts' => array_map(fn (InvoiceListView $each): array => [
                'key' => $each->value,
                'label' => $this->translator->trans($each->label(), [], 'admin', $locale),
                'count' => $each === $view ? $result['total'] : $this->query->count($criteria->in($each), $open, $overdue),
            ], InvoiceListView::cases()),
        ];
    }

    /**
     * @param list<string> $deniedForms
     *
     * @return list<array{id: string, title: string}>
     */
    public function forms(array $deniedForms): array
    {
        return $this->query->forms($deniedForms);
    }

    /**
     * The domain decides what is open, as payments arrive after the invoice.
     *
     * @return array{list<string>, list<string>}
     */
    private function openAndOverdue(InvoiceListCriteria $criteria, \DateTimeImmutable $today): array
    {
        $open = [];
        $overdue = [];
        foreach ($this->query->openCandidates($criteria) as $invoice) {
            match (InvoiceListStatus::of($invoice, false, $today)) {
                InvoiceListStatus::Open => $open[] = $invoice->getId(),
                InvoiceListStatus::Overdue => $overdue[] = $invoice->getId(),
                default => null,
            };
        }

        return [$open, $overdue];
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
            'kindKey' => $invoice->getType()->value,
            'issuedAt' => $invoice->getIssueDate()->format('Y-m-d'),
            'customer' => $customer['companyName'] ?? $customer['name'] ?? null,
            'form' => $form,
            'amount' => $this->money->format($invoice->getTotalMinor(), $currency, $locale),
            'amountOpen' => $open === null ? null : $this->money->format($open, $currency, $locale),
            'dueDate' => $invoice->getDueDate()?->format('Y-m-d'),
            'status' => $status === null ? null : $this->translator->trans($status->label(), [], 'admin', $locale),
            'statusKey' => $status?->value,
        ];
    }

    private function deliveryLabel(?EInvoiceDeliveryStatus $status, string $locale): ?string
    {
        return $status === null ? null : $this->translator->trans(self::LABEL . 'e_invoice.' . $status->value, [], 'admin', $locale);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\InvoiceList;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;

/**
 * The view chips over the invoice list, each a count of what it holds; the request names one as `?chip=`.
 *
 * @internal
 */
enum InvoiceListView: string
{
    case All = 'all';
    case Open = 'open';
    case Overdue = 'overdue';
    case Paid = 'paid';
    case Credited = 'credited';
    case CreditNotes = 'credit_notes';

    public static function fromQuery(string $chip): self
    {
        return self::tryFrom($chip) ?? self::All;
    }

    public function label(): string
    {
        return 'yiggle_hive.commerce.invoices.chip.' . $this->value;
    }

    /**
     * @return list<InvoiceType>
     */
    public function kinds(): array
    {
        return $this === self::CreditNotes ? [InvoiceType::CreditNote] : [];
    }

    /**
     * @return list<InvoiceListStatus>
     */
    public function statuses(): array
    {
        return match ($this) {
            self::All, self::CreditNotes => [],
            self::Open => [InvoiceListStatus::Open],
            self::Overdue => [InvoiceListStatus::Overdue],
            self::Paid => [InvoiceListStatus::Paid],
            self::Credited => [InvoiceListStatus::Credited],
        };
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\InvoiceList;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;

/**
 * Where an invoice stands for the editor. A credit note has no status of its own; the invoice it credits shows it.
 *
 * @internal
 */
enum InvoiceListStatus: string
{
    case Paid = 'paid';
    case Open = 'open';
    case Overdue = 'overdue';
    case Credited = 'credited';

    /**
     * The order decides what is still open, as payments arrive after the invoice.
     */
    public static function of(InvoiceInterface $invoice, bool $credited, \DateTimeImmutable $sellerDay): ?self
    {
        if ($invoice->getType() !== InvoiceType::Invoice) {
            return null;
        }

        return match (true) {
            $credited => self::Credited,
            $invoice->isOverdueOn($sellerDay) => self::Overdue,
            $invoice->getAmountDueMinor() > 0 && ($invoice->getOrder()?->getOpenAmount()->minor ?? 0) > 0 => self::Open,
            default => self::Paid,
        };
    }

    public function label(): string
    {
        return 'yiggle_hive.commerce.invoices.status.' . $this->value;
    }
}

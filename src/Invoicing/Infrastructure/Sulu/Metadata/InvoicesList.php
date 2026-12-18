<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Invoicing\Application\Admin\InvoiceList\InvoiceListStatus;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListInterface;

/**
 * @internal
 */
final readonly class InvoicesList implements AdminListInterface
{
    private const string LABEL = 'yiggle_hive.commerce.invoices.';

    #[\Override]
    public static function key(): string
    {
        return InvoicingAdminKeys::LIST_KEY;
    }

    #[\Override]
    public function build(AdminListBuilder $list): void
    {
        $list->column('number', self::LABEL . 'number')->alwaysVisible()->searchable()->notSortable()->shrink();
        $list->column('kind', self::LABEL . 'kind.title')->alwaysVisible()->notSortable()->shrink()
            ->filterOptions(self::options(array_map(static fn (InvoiceType $type): string => $type->value, InvoiceType::cases()), 'kind.'));
        $list->column('issuedAt', self::LABEL . 'issued_at')->alwaysVisible()->notSortable()->type('date')->shrink()
            ->filter('date');
        $list->column('customer', self::LABEL . 'customer')->alwaysVisible()->searchable()->notSortable();
        $list->column('form', self::LABEL . 'form')->alwaysVisible()->notSortable();
        $list->column('amount', self::LABEL . 'amount')->alwaysVisible()->notSortable()->shrink();
        $list->column('amountOpen', self::LABEL . 'amount_open')->alwaysVisible()->notSortable()->shrink();
        $list->column('dueDate', self::LABEL . 'due_date')->visible()->notSortable()->type('date')->shrink();
        $list->column('eInvoice', self::LABEL . 'e_invoice.title')->visible()->notSortable()->shrink();
        $list->column('status', self::LABEL . 'status.title')->alwaysVisible()->notSortable()->shrink()
            ->filterOptions(self::options(array_map(static fn (InvoiceListStatus $status): string => $status->value, InvoiceListStatus::cases()), 'status.'));
    }

    /**
     * @param list<string> $values
     *
     * @return array<string, string>
     */
    private static function options(array $values, string $prefix): array
    {
        return array_combine($values, array_map(static fn (string $value): string => self::LABEL . $prefix . $value, $values));
    }
}

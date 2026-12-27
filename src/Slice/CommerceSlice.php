<?php

declare(strict_types=1);

namespace Yiggle\Hive\Slice;

use Yiggle\Hive\Invoicing\Application\Layout\AsInvoiceBlock;
use Yiggle\Hive\Ordering\Application\OrderLine\AsOrderLineSource;
use Yiggle\Hive\Ordering\Application\PaymentReference\AsPaymentReferenceScheme;
use Yiggle\Hive\Ordering\Infrastructure\Symfony\ConnectedOrdersPass;
use Yiggle\Hive\Ordering\Infrastructure\Symfony\OrderLineSourceKindsPass;
use Yiggle\Hive\Payment\Application\AsPaymentProvider;
use Yiggle\Hive\Pricing\Domain\FieldType\FieldPriceInterface;
use Yiggle\Hive\Tax\Application\Regime\AsTaxRegime;

/**
 * What a form costs and how it is paid: prices, discount codes, VAT, payments, orders and invoices.
 *
 * @internal
 */
final class CommerceSlice extends Slice
{
    #[\Override]
    public static function key(): string
    {
        return 'commerce';
    }

    #[\Override]
    public static function place(): int
    {
        return 30;
    }

    #[\Override]
    public function contexts(): array
    {
        return ['pricing', 'discount', 'tax', 'payment', 'ordering', 'invoicing'];
    }

    #[\Override]
    public function needs(): array
    {
        return [FormsSlice::key()];
    }

    #[\Override]
    public function compilerPasses(): iterable
    {
        yield [new OrderLineSourceKindsPass()];
        yield [new ConnectedOrdersPass()];
    }

    #[\Override]
    public function uniqueKeys(): array
    {
        return [
            FieldPriceInterface::FIELD_PRICE_TAG => 'key',
            AsPaymentProvider::TAG => 'alias',
            AsOrderLineSource::TAG => 'key',
            AsTaxRegime::TAG => 'alias',
            AsInvoiceBlock::TAG => 'key',
            AsPaymentReferenceScheme::TAG => 'alias',
        ];
    }
}

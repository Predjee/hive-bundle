<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Brand;

use Yiggle\Hive\Shared\Application\Brand\BrandPreviewPartInterface;

/**
 * An invoice.
 *
 * @internal
 */
final readonly class InvoicePreviewPart implements BrandPreviewPartInterface
{
    #[\Override]
    public function part(): string
    {
        return 'invoices';
    }
}

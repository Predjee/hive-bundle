<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * Only fonts the bundle ships: dompdf reads no remote files.
 *
 * @internal
 */
enum InvoiceFont: string
{
    case Sans = 'sans';
    case Serif = 'serif';

    /**
     * Both ship with dompdf, so the PDF needs no font file of its own.
     */
    public function family(): string
    {
        return match ($this) {
            self::Sans => 'DejaVu Sans',
            self::Serif => 'DejaVu Serif',
        };
    }
}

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
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * Both modes add up to the same totals.
 *
 * @internal
 */
enum InvoiceBodyMode: string
{
    case EveryLine = 'every_line';

    /**
     * Lines with the same label, unit price and tax decision become one line with the summed quantity.
     */
    case Grouped = 'grouped';
}

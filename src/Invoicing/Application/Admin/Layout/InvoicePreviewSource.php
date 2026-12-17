<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Layout;

/**
 * @internal
 */
enum InvoicePreviewSource: string
{
    case Sample = 'sample';

    /**
     * The invoice issued last; there is none to show before the first is issued.
     */
    case Latest = 'latest';
}

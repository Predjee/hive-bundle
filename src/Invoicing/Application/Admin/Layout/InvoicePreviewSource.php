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
     * The invoice issued last, or the sample while none is issued.
     */
    case Latest = 'latest';
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Layout;

use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLogo;

/**
 * @internal
 */
interface InvoiceLogoSourceInterface
{
    /**
     * Copies the file of the media item's current version.
     *
     * @throws InvalidInvoiceLayout when the item is missing or its file is no PNG or JPEG of at most 500 KB
     */
    public function fromMedia(int $mediaId): InvoiceLogo;
}

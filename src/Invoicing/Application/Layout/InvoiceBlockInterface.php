<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout;

use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;

/**
 * One part of an invoice, placed in a zone of the page. Register it with `#[AsInvoiceBlock]`.
 *
 * @api
 */
interface InvoiceBlockInterface
{
    /**
     * Translation key, domain `admin`, the editor picks the block by.
     */
    public function label(): string;

    /**
     * @return non-empty-list<InvoiceZone>
     */
    public function allowedZones(): array;

    /**
     * A required block can be moved between its zones, never removed.
     */
    public function isRequired(): bool;

    public function settings(): InvoiceBlockSettings;
}

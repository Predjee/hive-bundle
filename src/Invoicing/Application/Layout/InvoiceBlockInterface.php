<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout;

use Yiggle\Hive\Invoicing\Application\Layout\View\InvoiceView;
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

    /**
     * The Twig template that renders the block. It receives `invoice` (the InvoiceView), `layout` (`footerText` and
     * `logo` as a data URI or null), `zone` (the zone's key) and the values context() returns. A host overrides it like any bundle template.
     */
    public function template(): string;

    /**
     * @param array<string, mixed> $settings the block's settings as saved in the layout version
     *
     * @return array<string, mixed>
     */
    public function context(InvoiceView $invoice, array $settings): array;
}

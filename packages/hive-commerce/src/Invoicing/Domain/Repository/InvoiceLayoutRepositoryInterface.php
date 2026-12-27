<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Repository;

use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;

/**
 * @internal
 */
interface InvoiceLayoutRepositoryInterface
{
    /**
     * The installation's layout, the first one made.
     */
    public function findDefault(): ?InvoiceLayout;

    /**
     * @return list<InvoiceLayoutVersion> newest first
     */
    public function versionsOf(InvoiceLayout $layout): array;

    public function findVersion(InvoiceLayout $layout, string $id): ?InvoiceLayoutVersion;

    /**
     * Stored with the next flush, together with its new version.
     */
    public function add(InvoiceLayout $layout): void;
}

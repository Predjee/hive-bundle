<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Invoicing;

use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceLayoutRepositoryInterface;

final class InMemoryInvoiceLayouts implements InvoiceLayoutRepositoryInterface
{
    /**
     * @var list<InvoiceLayout>
     */
    public array $layouts = [];

    #[\Override]
    public function findDefault(): ?InvoiceLayout
    {
        return $this->layouts[0] ?? null;
    }

    /**
     * A layout only holds its current version; earlier ones live in the database alone.
     */
    #[\Override]
    public function versionsOf(InvoiceLayout $layout): array
    {
        $current = $layout->getCurrentVersion();

        return $current instanceof InvoiceLayoutVersion ? [$current] : [];
    }

    #[\Override]
    public function findVersion(InvoiceLayout $layout, string $id): ?InvoiceLayoutVersion
    {
        $current = $layout->getCurrentVersion();

        return $current?->getId() === $id ? $current : null;
    }

    #[\Override]
    public function add(InvoiceLayout $layout): void
    {
        $this->layouts[] = $layout;
    }
}

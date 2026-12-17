<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Invoicing;

use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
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

    #[\Override]
    public function add(InvoiceLayout $layout): void
    {
        $this->layouts[] = $layout;
    }
}

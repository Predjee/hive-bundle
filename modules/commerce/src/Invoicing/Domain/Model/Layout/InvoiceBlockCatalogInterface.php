<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * @internal The registered invoice blocks, as the rules a layout version is checked against.
 */
interface InvoiceBlockCatalogInterface
{
    public function rule(string $block): ?InvoiceBlockRule;

    /**
     * @return list<InvoiceBlockRule>
     */
    public function required(): array;
}

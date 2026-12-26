<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

/**
 * A catalogue that only shows products: nothing sells them, so nothing counts them either.
 */
final class CatalogOnlyTestKernel extends CatalogTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_only';
    }

    #[\Override]
    protected function catalogOptions(): array
    {
        return [];
    }
}

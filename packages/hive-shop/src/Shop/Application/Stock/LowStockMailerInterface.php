<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock;

use Yiggle\Hive\Shop\Domain\LowItem;

/**
 * @internal
 */
interface LowStockMailerInterface
{
    /**
     * @param non-empty-list<LowItem> $items
     */
    public function mail(string $to, array $items, string $locale): void;
}

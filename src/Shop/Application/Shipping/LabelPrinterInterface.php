<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Yiggle\Hive\Shop\Domain\Model\ParcelLabel;

/**
 * @internal
 */
interface LabelPrinterInterface
{
    /**
     * @param non-empty-list<ParcelLabel> $labels
     */
    public function print(array $labels): PrintedLabels;
}

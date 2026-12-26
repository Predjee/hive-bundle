<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Report;

/**
 * @internal
 */
final readonly class SalesQuestion
{
    /**
     * @param list<string> $hiddenForms uuids of forms whose orders the asker may not see
     */
    public function __construct(
        public SalesPeriod $period,
        public SalesBasis $basis = SalesBasis::Paid,
        public array $hiddenForms = [],
    ) {
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Sale;

use Yiggle\Hive\Shop\Domain\Model\SaleValue;

/**
 * A sale as an editor asks for it.
 *
 * @internal
 */
final readonly class PlannedSale
{
    /**
     * @param \DateTimeImmutable|null $from  null for now
     * @param \DateTimeImmutable|null $until null until somebody ends it
     */
    public function __construct(
        public SaleValue $value,
        public ?\DateTimeImmutable $from = null,
        public ?\DateTimeImmutable $until = null,
    ) {
    }
}

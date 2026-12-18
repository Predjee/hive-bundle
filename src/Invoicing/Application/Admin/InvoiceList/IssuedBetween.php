<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\InvoiceList;

/**
 * From the start of one day up to, not including, the start of another; either side may be open.
 *
 * @internal
 */
final readonly class IssuedBetween
{
    public function __construct(
        public ?\DateTimeImmutable $from = null,
        public ?\DateTimeImmutable $until = null,
    ) {
    }
}

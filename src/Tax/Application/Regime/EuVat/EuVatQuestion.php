<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Application\Regime\EuVat;

use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * What decides the VAT on one line: what is sold, by whom, to whom and when.
 *
 * @internal
 */
final readonly class EuVatQuestion
{
    public function __construct(
        public TaxCategory $category,
        public EuVatSeller $seller,
        public \DateTimeImmutable $date,
        public EuVatCustomer $customer = new EuVatCustomer(),
        public SupplyKind $supplyKind = SupplyKind::Admission,
    ) {
    }
}

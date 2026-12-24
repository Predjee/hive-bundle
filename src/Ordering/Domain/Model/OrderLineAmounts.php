<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * In minor units of the order's currency; a discount has negative amounts.
 *
 * @internal
 */
#[ORM\Embeddable]
final readonly class OrderLineAmounts
{
    public function __construct(
        #[ORM\Column(name: 'quantity', type: 'integer')]
        public int $quantity,
        #[ORM\Column(name: 'unit_price_cents', type: 'integer')]
        public int $unitPriceMinor,
        #[ORM\Column(name: 'unit_price_includes_tax', type: 'boolean')]
        public bool $unitPriceIncludesTax,
        #[ORM\Column(name: 'net_cents', type: 'integer')]
        public int $netMinor,
        #[ORM\Column(name: 'tax_cents', type: 'integer')]
        public int $taxMinor,
        #[ORM\Column(name: 'gross_cents', type: 'integer')]
        public int $grossMinor,
    ) {
        if ($netMinor + $taxMinor !== $grossMinor) {
            throw new \InvalidArgumentException('An order line\'s net and tax must add up to its gross amount.');
        }
        if ($quantity < 1) {
            throw new \InvalidArgumentException('An order line needs a quantity of at least one.');
        }
    }
}

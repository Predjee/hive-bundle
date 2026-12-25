<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application;

use Yiggle\Hive\Form\Domain\Vat\VatPart;

/**
 * @internal
 */
final readonly class PricedAmount
{
    /**
     * @param list<VatPart> $vatParts
     * @param int|null      $unitMinor the price of one, when it is another than was entered
     */
    public function __construct(
        public int $grossMinor,
        public array $vatParts,
        public bool $includesVat,
        public ?int $unitMinor = null,
    ) {
    }
}

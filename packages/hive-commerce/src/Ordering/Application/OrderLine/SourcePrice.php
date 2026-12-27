<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\OrderLine;

use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * The unit price is in minor units of the given currency, or the form's when null; another currency than the form's is
 * refused. A null tax category means no VAT; a null supply kind means the form's. `usualMinor` is what one costs without
 * what makes it cheaper: the checkout shows it struck through, and nothing is worked out with it.
 *
 * @api
 */
final readonly class SourcePrice
{
    public const int MAX_UNIT_MINOR = 1_000_000_000;

    public function __construct(
        public int $unitMinor = 0,
        public ?TaxCategory $taxCategory = null,
        public ?string $currency = null,
        public ?SupplyKind $supplyKind = null,
        public bool $includesTax = true,
        public ?int $usualMinor = null,
    ) {
        if ($unitMinor < 0 || $unitMinor > self::MAX_UNIT_MINOR) {
            throw new \InvalidArgumentException(\sprintf('A line\'s unit price is 0 to %d cents.', self::MAX_UNIT_MINOR));
        }
        if ($usualMinor !== null && ($usualMinor < 0 || $usualMinor > self::MAX_UNIT_MINOR)) {
            throw new \InvalidArgumentException(\sprintf('What a line usually costs is 0 to %d cents.', self::MAX_UNIT_MINOR));
        }
        if ($currency !== null && preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new \InvalidArgumentException('A line\'s currency is a three-letter ISO 4217 code.');
        }
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\OrderLine;

use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * The unit price is in minor units of the given currency, or the form's when null; another currency than the form's is
 * refused. A null tax category means no VAT; a null supply kind means the form's. An item reference reserves its
 * quantity through the host's availability. Text is always shown as plain text, never as HTML.
 *
 * @api
 */
final readonly class SourceLine
{
    public const int MAX_LENGTH = 255;

    public const int MAX_DESCRIPTION_LENGTH = 2000;

    public const int MAX_QUANTITY = 10_000;

    public const int MAX_UNIT_MINOR = 1_000_000_000;

    public function __construct(
        public string $label,
        public int $quantity = 1,
        public int $unitMinor = 0,
        public ?TaxCategory $taxCategory = null,
        public ?string $itemReference = null,
        public ?string $description = null,
        public ?string $currency = null,
        public ?SupplyKind $supplyKind = null,
    ) {
        self::assertText($label, 'label');
        if ($itemReference !== null) {
            self::assertText($itemReference, 'item reference');
        }
        if ($description !== null && (\strlen($description) > self::MAX_DESCRIPTION_LENGTH || preg_match('/[\x00-\x09\x0B-\x1F\x7F]/', $description) === 1)) {
            throw new \InvalidArgumentException(\sprintf('A line\'s description has at most %d printable characters or line breaks.', self::MAX_DESCRIPTION_LENGTH));
        }
        self::assertAmounts($quantity, $unitMinor);
        if ($currency !== null && preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new \InvalidArgumentException('A line\'s currency is a three-letter ISO 4217 code.');
        }
    }

    public function totalMinor(): int
    {
        return $this->quantity * $this->unitMinor;
    }

    private static function assertText(string $text, string $name): void
    {
        if (trim($text) === '' || \strlen($text) > self::MAX_LENGTH || preg_match('/[\x00-\x1F\x7F]/', $text) === 1) {
            throw new \InvalidArgumentException(\sprintf('A line\'s %s has 1 to %d printable characters.', $name, self::MAX_LENGTH));
        }
    }

    private static function assertAmounts(int $quantity, int $unitMinor): void
    {
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw new \InvalidArgumentException(\sprintf('A line\'s quantity is 1 to %d.', self::MAX_QUANTITY));
        }
        if ($unitMinor < 0 || $unitMinor > self::MAX_UNIT_MINOR) {
            throw new \InvalidArgumentException(\sprintf('A line\'s unit price is 0 to %d cents.', self::MAX_UNIT_MINOR));
        }
    }
}

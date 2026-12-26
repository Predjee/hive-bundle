<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\OrderLine;

use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * An item reference reserves its quantity through the host's availability. Text is always shown as plain text, never
 * as HTML.
 *
 * @api
 */
final readonly class SourceLine
{
    public const int MAX_LENGTH = 255;

    public const int MAX_DESCRIPTION_LENGTH = 2000;

    public const int MAX_QUANTITY = 10_000;

    public int $unitMinor;

    public ?TaxCategory $taxCategory;

    public ?string $currency;

    public ?SupplyKind $supplyKind;

    public bool $includesTax;

    public ?int $usualMinor;

    public function __construct(
        public string $label,
        public int $quantity = 1,
        SourcePrice $price = new SourcePrice(),
        public ?string $itemReference = null,
        public ?string $description = null,
        public ?string $articleNumber = null,
    ) {
        self::assertText($label, 'label');
        if ($itemReference !== null) {
            self::assertText($itemReference, 'item reference');
        }
        if ($articleNumber !== null) {
            self::assertText($articleNumber, 'article number');
        }
        if ($description !== null && (\strlen($description) > self::MAX_DESCRIPTION_LENGTH || preg_match('/[\x00-\x09\x0B-\x1F\x7F]/', $description) === 1)) {
            throw new \InvalidArgumentException(\sprintf('A line\'s description has at most %d printable characters or line breaks.', self::MAX_DESCRIPTION_LENGTH));
        }
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw new \InvalidArgumentException(\sprintf('A line\'s quantity is 1 to %d.', self::MAX_QUANTITY));
        }
        $this->unitMinor = $price->unitMinor;
        $this->taxCategory = $price->taxCategory;
        $this->currency = $price->currency;
        $this->supplyKind = $price->supplyKind;
        $this->includesTax = $price->includesTax;
        $this->usualMinor = $price->usualMinor;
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
}

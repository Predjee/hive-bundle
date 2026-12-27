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

    public const int MAX_CUSTOMER_TEXT_LENGTH = 20_000;

    public const int MAX_QUANTITY = 10_000;

    public int $unitMinor;

    public ?TaxCategory $taxCategory;

    public ?string $currency;

    public ?SupplyKind $supplyKind;

    public bool $includesTax;

    public ?int $usualMinor;

    public ?string $articleNumber;

    public ?string $customerText;

    public ?string $contents;

    public function __construct(
        public string $label,
        public int $quantity = 1,
        SourcePrice $price = new SourcePrice(),
        public ?string $itemReference = null,
        public ?string $description = null,
        SourceGoods $goods = new SourceGoods(),
    ) {
        self::assertText($label, 'label');
        if ($itemReference !== null) {
            self::assertText($itemReference, 'item reference');
        }
        self::assertLines($description, 'description', self::MAX_DESCRIPTION_LENGTH);
        self::assertGoods($goods);
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw new \InvalidArgumentException(\sprintf('A line\'s quantity is 1 to %d.', self::MAX_QUANTITY));
        }
        $this->unitMinor = $price->unitMinor;
        $this->taxCategory = $price->taxCategory;
        $this->currency = $price->currency;
        $this->supplyKind = $price->supplyKind;
        $this->includesTax = $price->includesTax;
        $this->articleNumber = $goods->articleNumber;
        $this->customerText = $goods->customerText;
        $this->contents = $goods->contents;
        $this->usualMinor = $price->usualMinor;
    }

    public function totalMinor(): int
    {
        return $this->quantity * $this->unitMinor;
    }

    private static function assertGoods(SourceGoods $goods): void
    {
        if ($goods->articleNumber !== null) {
            self::assertText($goods->articleNumber, 'article number');
        }
        self::assertLines($goods->customerText, 'customer text', self::MAX_CUSTOMER_TEXT_LENGTH);
        self::assertLines($goods->contents, 'contents', self::MAX_CUSTOMER_TEXT_LENGTH);
    }

    private static function assertLines(?string $text, string $name, int $length): void
    {
        if ($text !== null && (\strlen($text) > $length || preg_match('/[\x00-\x09\x0B-\x1F\x7F]/', $text) === 1)) {
            throw new \InvalidArgumentException(\sprintf('A line\'s %s has at most %d printable characters or line breaks.', $name, $length));
        }
    }

    private static function assertText(string $text, string $name): void
    {
        if (trim($text) === '' || \strlen($text) > self::MAX_LENGTH || preg_match('/[\x00-\x1F\x7F]/', $text) === 1) {
            throw new \InvalidArgumentException(\sprintf('A line\'s %s has 1 to %d printable characters.', $name, self::MAX_LENGTH));
        }
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Receipt;

use Symfony\Component\Validator\Constraints as Assert;
use Yiggle\Hive\Form\Domain\Vat\VatPart;

/**
 * Besides what the customer sees, it carries what an order line stores: the unit price as entered (with or without
 * VAT), where the price came from, and the item it reserves.
 *
 * @internal
 */
final readonly class ReceiptLine
{
    public ?string $description;

    public ?string $groupKey;

    public ?string $groupTitle;

    public ?string $itemTitle;

    public int $quantity;

    public ?int $unitMinor;

    public ?string $articleNumber;

    /**
     * What the customer wants on it, one text on each line; the description says it too.
     */
    public ?string $customerText;

    /**
     * What is in it when it is a set, one part on each line; the description says it too.
     */
    public ?string $contents;

    public bool $unitIncludesVat;

    public ?int $insteadMinor;

    public ?string $sourceField;

    public ?string $sourceKey;

    public ?string $sourceOption;

    public ?string $discountCode;

    public ?string $itemReference;

    public bool $surcharge;

    /**
     * @param list<VatPart> $vatParts empty when no rate is configured
     */
    public function __construct(
        #[Assert\NotBlank]
        public string $label,
        #[Assert\NotNull]
        public int $amountMinor,
        ReceiptLineContext $context = new ReceiptLineContext(),
        public array $vatParts = [],
        ReceiptLineUnit $unit = new ReceiptLineUnit(),
        ReceiptLineOrigin $origin = new ReceiptLineOrigin(),
    ) {
        $this->description = $context->description;
        $this->groupKey = $context->groupKey;
        $this->groupTitle = $context->groupTitle;
        $this->itemTitle = $context->itemTitle;
        $this->articleNumber = $context->goods->articleNumber;
        $this->customerText = $context->goods->customerText;
        $this->contents = $context->goods->contents;
        $this->quantity = $unit->quantity;
        $this->unitMinor = $unit->minor;
        $this->unitIncludesVat = $unit->includesVat;
        $this->insteadMinor = $unit->lineInsteadMinor !== null && $unit->lineInsteadMinor > $amountMinor ? $unit->lineInsteadMinor : null;
        $this->sourceField = $origin->sourceField;
        $this->sourceKey = $origin->sourceKey;
        $this->sourceOption = $origin->sourceOption;
        $this->discountCode = $origin->discountCode;
        $this->itemReference = $origin->itemReference;
        $this->surcharge = $origin->surcharge;
    }

    /**
     * What it is and how many, as the customer reads it. A field says how many in its description.
     */
    public function getTitle(): string
    {
        return $this->quantity > 1 && $this->sourceField === null ? $this->quantity . ' × ' . $this->label : $this->label;
    }

    /**
     * A line without one is a single item at its amount.
     */
    public function unitPriceMinor(): int
    {
        return $this->unitMinor ?? $this->amountMinor;
    }

    public function isDiscount(): bool
    {
        return $this->discountCode !== null;
    }

    public function getPriceMinor(): int
    {
        return $this->amountMinor;
    }
}

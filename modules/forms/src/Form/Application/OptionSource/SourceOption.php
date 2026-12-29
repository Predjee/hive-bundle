<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\OptionSource;

use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;

/**
 * The unit price is in minor units of the form's currency; a null tax category falls back to the field's. An item
 * reference makes a chosen option reserve one unit through the host's availability.
 *
 * @api
 */
final class SourceOption
{
    public const int MAX_LENGTH = 255;

    public private(set) bool $isSoldOut = false;

    public private(set) bool $isOffered = true;

    public private(set) ?string $hint = null;

    public private(set) bool $isSurcharge = false;

    public private(set) ?string $image = null;

    public private(set) ?string $description = null;

    public private(set) ?string $day = null;

    public private(set) ?string $shortLabel = null;

    public private(set) ?int $left = null;

    public private(set) ?int $fromMinor = null;

    public private(set) bool $isOnTop = false;

    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly int $unitMinor = 0,
        public readonly ?TaxCategory $taxCategory = null,
        public readonly ?string $itemReference = null,
        public readonly ?SupplyKind $supplyKind = null,
    ) {
        foreach ([
            'value' => $value,
            'label' => $label,
            'item reference' => $itemReference ?? 'x',
        ] as $name => $text) {
            if (trim($text) === '' || \strlen($text) > self::MAX_LENGTH || preg_match('/[\x00-\x1F\x7F]/', $text) === 1) {
                throw new \InvalidArgumentException(\sprintf('An option\'s %s has 1 to %d printable characters.', $name, self::MAX_LENGTH));
            }
        }
        if ($unitMinor < 0) {
            throw new \InvalidArgumentException('An option\'s unit price is at least zero cents.');
        }
    }

    /**
     * Shown, but it cannot be chosen.
     */
    public function soldOut(): self
    {
        $option = clone $this;
        $option->isSoldOut = true;

        return $option;
    }

    /**
     * Never shown and never accepted; earlier answers with it keep their label.
     */
    public function notOffered(): self
    {
        $option = clone $this;
        $option->isOffered = false;

        return $option;
    }

    /**
     * Its price comes on top of what is bought, such as delivery: a discount code can leave it out.
     */
    public function asSurcharge(): self
    {
        $option = clone $this;
        $option->isSurcharge = true;

        return $option;
    }

    /**
     * A sentence below the label where options are shown as cards, such as what a ticket opens.
     */
    public function describedAs(string $description): self
    {
        $option = clone $this;
        $option->description = trim($description) === '' ? null : $description;

        return $option;
    }

    /**
     * It is for one day, so a calendar can show it.
     *
     * @param string      $day        such as `2027-07-24`
     * @param string|null $shortLabel what to call it where the day is said already, such as `10:00 – 12:00`
     */
    public function onDay(string $day, ?string $shortLabel = null): self
    {
        $option = clone $this;
        $option->day = $day;
        $option->shortLabel = $shortLabel;

        return $option;
    }

    /**
     * How many there still are, which a card says when it are few.
     */
    public function withLeft(?int $left): self
    {
        $option = clone $this;
        $option->left = $left;

        return $option;
    }

    /**
     * What the cheapest thing costs that somebody chooses next, such as a ticket on this day. The option itself costs its own price.
     */
    public function startingAt(?int $minor): self
    {
        $option = clone $this;
        $option->fromMinor = $minor;

        return $option;
    }

    /**
     * It goes with another option and not by itself: where people say how many they want, it comes with one of the others.
     */
    public function onTop(): self
    {
        $option = clone $this;
        $option->isOnTop = true;

        return $option;
    }

    /**
     * Text behind the label where a visitor chooses, such as the price; not on the order.
     */
    public function withHint(string $hint): self
    {
        $option = clone $this;
        $option->hint = $hint;

        return $option;
    }

    /**
     * The address of a picture, shown where a field shows all its choices. The label says what it is, so it needs no text of its
     * own.
     */
    public function withImage(?string $url): self
    {
        $option = clone $this;
        $option->image = $url;

        return $option;
    }

    /**
     * In the shape of the editor's own.
     *
     * @internal
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            // The form builder shows options as blocks, and Sulu's block editor breaks on one without a type.
            'type' => 'option',
            'label' => $this->label,
            'value' => $this->value,
            'price' => \sprintf('%d.%02d', intdiv($this->unitMinor, 100), $this->unitMinor % 100),
            'priceMinor' => $this->unitMinor,
            'taxCategory' => $this->taxCategory?->value,
            'supplyKind' => $this->supplyKind?->value,
            'itemReference' => $this->itemReference,
            'soldOut' => $this->isSoldOut,
            'offered' => $this->isOffered,
            'hint' => $this->hint,
            'image' => $this->image,
            'surcharge' => $this->isSurcharge,
            'description' => $this->description,
            'day' => $this->day,
            'shortLabel' => $this->shortLabel,
            'left' => $this->left,
            'fromMinor' => $this->fromMinor,
            'onTop' => $this->isOnTop,
        ];
    }
}

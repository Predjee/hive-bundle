<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Domain\Model;

/**
 * Stored with the answers, so later changes to the code never change an existing receipt.
 *
 * @internal
 */
final readonly class AppliedDiscount
{
    /**
     * @param int $value percentage (1–100) or a fixed amount in minor units
     * @param string|null $hold the visitor holding a single-use code while the payment is open
     */
    public function __construct(
        public string $code,
        public DiscountType $type,
        public int $value,
        public ?string $hold = null,
        public DiscountConditions $conditions = new DiscountConditions(),
    ) {
    }

    public function heldBy(string $holder): self
    {
        return new self($this->code, $this->type, $this->value, $holder, $this->conditions);
    }

    /**
     * An amount means something in one currency only, a percentage in every one.
     */
    public function needsCurrency(): bool
    {
        return $this->type === DiscountType::Fixed || $this->conditions->minimumMinor > 0;
    }

    /**
     * Percentages round half up on what is covered; the discount never exceeds that.
     */
    public function amountFor(int $totalMinor): int
    {
        if ($totalMinor <= 0) {
            return 0;
        }

        $amount = match ($this->type) {
            DiscountType::Percentage => intdiv($totalMinor * max(0, min(100, $this->value)) + 50, 100),
            DiscountType::Fixed => max(0, $this->value),
        };

        return min($amount, $totalMinor);
    }

    /**
     * Without the amount it counts from: that was reached when the answers were stored.
     *
     * @return array{code: string, type: string, value: int, hold?: string, covers_surcharges?: false}
     */
    public function toArray(): array
    {
        $data = [
            'code' => $this->code,
            'type' => $this->type->value,
            'value' => $this->value,
        ];
        if ($this->hold !== null) {
            $data['hold'] = $this->hold;
        }
        if (! $this->conditions->coversSurcharges) {
            $data['covers_surcharges'] = false;
        }

        return $data;
    }

    public static function fromArray(mixed $data): ?self
    {
        if (! \is_array($data) || ! \is_string($data['code'] ?? null) || ! \is_int($data['value'] ?? null)) {
            return null;
        }
        $type = DiscountType::tryFrom(\is_string($data['type'] ?? null) ? $data['type'] : '');

        $hold = \is_string($data['hold'] ?? null) ? $data['hold'] : null;

        return $type === null ? null : new self($data['code'], $type, $data['value'], $hold, new DiscountConditions(coversSurcharges: ($data['covers_surcharges'] ?? true) !== false));
    }
}

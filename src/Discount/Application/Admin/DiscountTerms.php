<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin;

use Yiggle\Hive\Discount\Domain\Model\DiscountType;

/**
 * @internal
 */
final readonly class DiscountTerms
{
    /**
     * @param int $value percentage (1–100) or a fixed amount in minor units
     * @param list<string> $forms
     */
    private function __construct(
        public DiscountType $type,
        public int $value,
        public ?\DateTimeImmutable $validFrom,
        public ?\DateTimeImmutable $validUntil,
        public array $forms,
        public bool $active,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @throws InvalidDiscountCode
     */
    public static function fromAdmin(array $data): self
    {
        $type = DiscountType::tryFrom(\is_string($data['type'] ?? null) ? $data['type'] : '') ?? DiscountType::Percentage;
        $validFrom = self::date($data['validFrom'] ?? null);
        $validUntil = self::date($data['validUntil'] ?? null);
        if ($validFrom !== null && $validUntil !== null && $validUntil < $validFrom) {
            throw InvalidDiscountCode::because('yiggle_hive.commerce.discount_codes.until_before_from');
        }

        return new self(
            $type,
            self::value($type, $data['value'] ?? null),
            $validFrom,
            $validUntil,
            array_values(array_filter(\is_array($data['forms'] ?? null) ? $data['forms'] : [], static fn (mixed $form): bool => \is_string($form) && $form !== '')),
            ($data['active'] ?? true) !== false,
        );
    }

    /**
     * The editor enters a percentage or an amount in the currency; a fixed amount is kept in minor units.
     *
     * @throws InvalidDiscountCode
     */
    private static function value(DiscountType $type, mixed $entered): int
    {
        $amount = is_numeric($entered) ? (float) $entered : 0.0;
        $value = $type === DiscountType::Percentage ? (int) round($amount) : (int) round($amount * 100);
        if ($value <= 0 || ($type === DiscountType::Percentage && $value > 100)) {
            throw InvalidDiscountCode::because('yiggle_hive.commerce.discount_codes.invalid_value');
        }

        return $value;
    }

    private static function date(mixed $value): ?\DateTimeImmutable
    {
        if (! \is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception) {
            throw InvalidDiscountCode::because('yiggle_hive.commerce.discount_codes.invalid_date');
        }
    }
}

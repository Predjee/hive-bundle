<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin;

use Yiggle\Hive\Discount\Application\Admin\Input\DiscountTermsInput;
use Yiggle\Hive\Discount\Domain\Model\DiscountConditions;
use Yiggle\Hive\Discount\Domain\Model\DiscountType;
use Yiggle\Hive\Shared\Application\Time\SiteClock;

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
        public DiscountConditions $conditions,
        public ?\DateTimeImmutable $validFrom,
        public ?\DateTimeImmutable $validUntil,
        public array $forms,
    ) {
    }

    /**
     * @throws InvalidDiscountCode
     */
    public static function fromInput(DiscountTermsInput $input, SiteClock $clock): self
    {
        $type = $input->type ?? DiscountType::Percentage;
        $validFrom = self::moment('validFrom', $input->validFrom, $clock);
        $validUntil = self::moment('validUntil', $input->validUntil, $clock);
        if ($validFrom !== null && $validUntil !== null && $validUntil < $validFrom) {
            throw InvalidDiscountCode::at('validUntil', 'yiggle_hive.commerce.discount_codes.until_before_from');
        }

        return new self($type, self::value($type, $input->value), self::conditions($input), $validFrom, $validUntil, $input->forms());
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
            throw InvalidDiscountCode::at('value', 'yiggle_hive.commerce.discount_codes.invalid_value');
        }

        return $value;
    }

    /**
     * @throws InvalidDiscountCode
     */
    private static function conditions(DiscountTermsInput $input): DiscountConditions
    {
        $minimum = is_numeric($input->minimum) ? (float) $input->minimum : 0.0;
        if ($minimum < 0) {
            throw InvalidDiscountCode::at('minimum', 'yiggle_hive.commerce.discount_codes.invalid_minimum');
        }

        return new DiscountConditions((int) round($minimum * 100), $input->skipsSurcharges !== true);
    }

    private static function moment(string $property, ?string $value, SiteClock $clock): ?\DateTimeImmutable
    {
        try {
            return $clock->read($value);
        } catch (\InvalidArgumentException) {
            throw InvalidDiscountCode::at($property, 'yiggle_hive.commerce.discount_codes.invalid_date');
        }
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\UserInterface;

use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountCodeSeries;
use Yiggle\Hive\Discount\Domain\Model\DiscountType;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shared\Application\Money\SiteCurrency;
use Yiggle\Hive\Shared\Application\Time\SiteClock;

/**
 * What a code or a series gives, as its form takes it and as lists show it.
 *
 * @internal
 */
final readonly class DiscountFields
{
    public function __construct(
        private SiteClock $clock,
        private SiteCurrency $site,
        private MoneyFormatter $money = new MoneyFormatter(),
    ) {
    }

    /**
     * @return array{type: string, value: string, minimum: string|null, skipsSurcharges: bool, validFrom: string|null, validUntil: string|null}
     */
    public function of(DiscountCode|DiscountCodeSeries $discount): array
    {
        $conditions = $discount->getConditions();

        return [
            'type' => $discount->getType()->value,
            'value' => $discount->getType() === DiscountType::Percentage ? (string) $discount->getValue() : $this->site->currency->toDecimal($discount->getValue()),
            'minimum' => $conditions->minimumMinor === 0 ? null : $this->site->currency->toDecimal($conditions->minimumMinor),
            'skipsSurcharges' => ! $conditions->coversSurcharges,
            'validFrom' => $this->clock->write($discount->getValidFrom()),
            'validUntil' => $this->clock->write($discount->getValidUntil()),
        ];
    }

    /**
     * "10%" or "€ 10,00", in the editor's language.
     */
    public function label(DiscountType $type, int $value, string $locale): string
    {
        return $type === DiscountType::Percentage ? $value . '%' : $this->money->format($value, $this->site->currency->code, $locale);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\UserInterface\Controller\Admin;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountType;
use Yiggle\Hive\Discount\UserInterface\DiscountCodeUsage;
use Yiggle\Hive\Shared\Application\Time\SiteClock;

/**
 * A discount code as its form, the list of codes and the list of a series show it.
 *
 * @internal
 */
final readonly class DiscountCodeAnswers
{
    public function __construct(
        private DiscountCodeUsage $usage,
        private TranslatorInterface $translator,
        private SiteClock $clock,
    ) {
    }

    /**
     * @return array<string, mixed> the values of its form
     */
    public function form(DiscountCode $code, string $locale): array
    {
        $data = [
            'id' => $code->getUuid(),
            'code' => $code->getCode(),
            'type' => $code->getType()->value,
            'value' => $code->getType() === DiscountType::Percentage ? (string) $code->getValue() : number_format($code->getValue() / 100, 2, '.', ''),
            ...DiscountConditionFields::of($code->getConditions()),
            'validFrom' => $this->clock->write($code->getValidFrom()),
            'validUntil' => $this->clock->write($code->getValidUntil()),
            'maxUses' => $code->usage()->maxUses(),
            'uses' => $code->usage()->uses(),
            'forms' => $code->getForms(),
            'active' => $code->isActive(),
        ];

        return $this->seriesFields($code, $locale) + $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function seriesFields(DiscountCode $code, string $locale): array
    {
        $series = $code->getSeries();
        if ($series === null) {
            return [];
        }
        $usedOn = $this->usage->usedOn($code, $locale);

        return [
            'active' => $code->isSwitchedOn(),
            'seriesName' => $series->getName(),
            'usedOn' => $usedOn['label'] ?? null,
            'usedOnForm' => $usedOn['form'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function seriesRow(DiscountCode $code, string $locale): array
    {
        return [
            'id' => $code->getUuid(),
            'code' => $code->getCode(),
            'used' => $code->usage()->uses() > 0,
            'usedOn' => $this->usage->usedOn($code, $locale)['label'] ?? null,
            'active' => $code->isSwitchedOn(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function row(DiscountCode $code, string $locale): array
    {
        return [
            'id' => $code->getUuid(),
            'code' => $code->getCode(),
            'discount' => DiscountCodeUsage::discountLabel($code->getType(), $code->getValue(), $locale),
            'validUntil' => $code->getValidUntil()?->format(\DATE_ATOM),
            'uses' => $code->usage()->maxUses() === null
                ? (string) $code->usage()->uses()
                : $this->translator->trans('yiggle_hive.commerce.discount_codes.uses_of', [
                    '{used}' => $code->usage()->uses(),
                    '{max}' => $code->usage()->maxUses(),
                ], 'admin', $locale),
            'forms' => $code->getForms() === [] ? $this->translator->trans('yiggle_hive.commerce.discount_codes.all_forms', [], 'admin', $locale) : (string) \count($code->getForms()),
            'active' => $code->isActive(),
        ];
    }
}

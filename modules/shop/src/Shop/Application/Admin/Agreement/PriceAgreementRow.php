<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Agreement;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shop\Domain\AgreedStep;
use Yiggle\Hive\Shop\Domain\Model\PriceAgreement;

/**
 * A price agreement in the list: with whom, on what, and what it says.
 *
 * @internal
 */
final readonly class PriceAgreementRow
{
    private const string KEY = 'yiggle_hive.shop.agreement.';

    public function __construct(
        private CoveringText $covering,
        private MoneyFormatter $money,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return array{id: string, label: string, sub: string, badges: list<array{tone: string, text: string}>}
     */
    public function of(PriceAgreement $agreement, string $locale): array
    {
        $state = match (true) {
            $this->covering->isGroupGone($agreement) => 'group_gone',
            $agreement->isActive() => 'active',
            default => 'inactive',
        };

        return [
            'id' => $agreement->getId(),
            'label' => $agreement->getName(),
            'sub' => implode(' · ', [
                ...$this->covering->of($agreement, $locale),
                ...array_map(fn (AgreedStep $step): string => $this->step($step, $agreement->getCurrency(), $locale), $agreement->getSteps()),
            ]),
            'badges' => [[
                'tone' => match ($state) {
                    'group_gone' => 'danger',
                    'active' => 'success',
                    default => 'neutral',
                },
                'text' => $this->trans($state, $locale),
            ]],
        ];
    }

    private function step(AgreedStep $step, string $currency, string $locale): string
    {
        $value = $step->value->percent === null ? $this->money->format((int) $step->value->amountMinor, $currency, $locale) : $this->trans('row_percent', $locale, [
            '{percent}' => $step->value->percent,
        ]);

        return $step->from === 1 ? $value : $this->trans('row_from', $locale, [
            '{from}' => $step->from,
            '{value}' => $value,
        ]);
    }

    /**
     * @param array<string, string|int> $parameters
     */
    private function trans(string $key, string $locale, array $parameters = []): string
    {
        return $this->translator->trans(self::KEY . $key, $parameters, 'admin', $locale);
    }
}

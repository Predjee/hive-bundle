<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Delivery;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shop\Domain\DeliveryRate;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;

/**
 * A delivery method in the list, with what it costs where.
 *
 * @internal
 */
final readonly class DeliveryMethodRow
{
    private const string KEY = 'yiggle_hive.shop.delivery.';

    public function __construct(
        private MoneyFormatter $money,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param string $locale of the names
     * @param string $adminLocale of everything around them
     *
     * @return array{id: string, label: string, sub: string, badges: list<array{tone: string, text: string}>}
     */
    public function of(DeliveryMethod $method, string $locale, string $adminLocale): array
    {
        $costs = $method->getWay() === DeliveryWay::PickUp ? [] : array_map(fn (DeliveryRate $rate): string => $this->cost($rate, $method->getCurrency(), $adminLocale), $method->getRates());

        return [
            'id' => $method->getId(),
            'label' => $method->getNames()->shownIn($locale),
            'sub' => implode(' · ', [$this->trans('way.' . $method->getWay()->value, $adminLocale), ...$costs]),
            'badges' => [[
                'tone' => $method->isActive() ? 'success' : 'neutral',
                'text' => $this->trans($method->isActive() ? 'active' : 'inactive', $adminLocale),
            ]],
        ];
    }

    private function cost(DeliveryRate $rate, string $currency, string $locale): string
    {
        return $this->trans($rate->freeFrom === null ? 'row_cost' : 'row_cost_free_from', $locale, [
            '{countries}' => $rate->countries === [] ? $this->trans('row_everywhere', $locale) : implode(', ', array_map(static fn (string $country): string => \Locale::getDisplayRegion('-' . $country, $locale), $rate->countries)),
            '{price}' => $this->money->format($rate->minor, $currency, $locale) . ($rate->maxGrams === null ? '' : ' ' . $this->trans('row_weight', $locale, [
                '{weight}' => (string) \NumberFormatter::create($locale, \NumberFormatter::DECIMAL)?->format($rate->maxGrams / 1000),
            ])),
            '{free}' => $rate->freeFrom === null ? '' : $this->money->format($rate->freeFrom, $currency, $locale),
        ]);
    }

    /**
     * @param array<string, string> $parameters
     */
    private function trans(string $key, string $locale, array $parameters = []): string
    {
        return $this->translator->trans(self::KEY . $key, $parameters, 'admin', $locale);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Delivery;

use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shared\Domain\WholeNumber;
use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServices;
use Yiggle\Hive\Shop\Domain\DeliveryRate;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;

/**
 * @internal
 */
final readonly class DeliveryMethodMapper
{
    private const string ERROR = 'yiggle_hive.shop.delivery.error.';

    public function __construct(
        private Prices $prices,
        private ShippingServices $shipping,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function create(DeliveryMethodInput $input, string $locale): DeliveryMethod
    {
        $names = self::named(Labels::of([]), $locale, $input->name);
        $method = new DeliveryMethod($names, DeliveryWay::tryFrom($input->way ?? '') ?? DeliveryWay::Send, $this->prices->currency->code);
        $this->apply($method, $input, $locale);

        return $method;
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function apply(DeliveryMethod $method, DeliveryMethodInput $input, string $locale): void
    {
        $method->rename(self::named($method->getNames(), $locale, $input->name));
        $method->deliverBy(DeliveryWay::tryFrom($input->way ?? '') ?? $method->getWay());
        $method->activate($input->active ?? $method->isActive());
        $method->startBeforePayment($input->beforePayment ?? $method->isBeforePayment());
        $method->moveTo($input->position ?? $method->getPosition());
        if ($input->taxCategory !== null) {
            $method->tax(TaxCategory::tryFrom($input->taxCategory));
        }
        // A service that gives no answer now is no reason to forget what was chosen.
        if ($input->shipping !== null && $input->shipping !== $method->getShipping()?->key()) {
            $method->shipWith($this->shipping->chosen($input->shipping));
        }
        if ($input->rates !== null) {
            $method->charge($this->rates($input->rates), $this->prices->currency->code);
        }
        if ($method->getWay() === DeliveryWay::Send && $method->getRates() === []) {
            throw CatalogRuleViolation::at('rates', self::ERROR . 'rate_required');
        }
    }

    /**
     * @throws CatalogRuleViolation
     */
    private static function named(Labels $names, string $locale, ?string $entered): Labels
    {
        try {
            return Labels::required($names->withText($locale, $entered)->all());
        } catch (CatalogRuleViolation $violation) {
            throw $violation->on('name');
        }
    }

    /**
     * @param list<array<string, mixed>> $entered
     *
     * @return list<DeliveryRate>
     */
    private function rates(array $entered): array
    {
        $rates = [];
        $taken = [];
        foreach ($entered as $rate) {
            $countries = \is_array($rate['countries'] ?? null) ? array_values(array_filter($rate['countries'], \is_string(...))) : [];
            $maxGrams = self::grams($rate['maxWeight'] ?? null);
            // The price for every other country is given once too, per weight.
            $named = array_map(static fn (string $country): string => $country . ' ' . $maxGrams, $countries === [] ? [''] : $countries);
            self::assertNew($named, $taken);
            $taken = [...$taken, ...$named];
            $rates[] = new DeliveryRate($countries, $this->amount($rate['price'] ?? null) ?? throw CatalogRuleViolation::at('rates', self::ERROR . 'price_missing'), $this->amount($rate['freeFrom'] ?? null), $maxGrams);
        }

        return $rates;
    }

    /**
     * @param list<string> $countries each with the weight it is for
     * @param list<string> $taken
     */
    private static function assertNew(array $countries, array $taken): void
    {
        $twice = array_values(array_intersect($countries, $taken))[0] ?? null;
        if ($twice !== null) {
            $twice = explode(' ', $twice)[0];
            throw CatalogRuleViolation::at('rates', self::ERROR . ($twice === '' ? 'other_countries_twice' : 'country_twice'), [
                '{country}' => $twice,
            ]);
        }
    }

    /**
     * @throws CatalogRuleViolation
     */
    private static function grams(mixed $kilos): ?int
    {
        if (! \is_scalar($kilos) || trim((string) $kilos) === '') {
            return null;
        }
        $number = str_replace(',', '.', trim((string) $kilos));

        $grams = is_numeric($number) && (float) $number > 0 ? WholeNumber::rounded((float) $number * 1000) : null;

        return $grams ?? throw CatalogRuleViolation::at('rates', self::ERROR . 'no_weight', [
            '{weight}' => (string) $kilos,
        ]);
    }

    private function amount(mixed $entered): ?int
    {
        if (! \is_scalar($entered) || trim((string) $entered) === '') {
            return null;
        }

        return $this->prices->read((string) $entered) ?? throw CatalogRuleViolation::at('rates', self::ERROR . 'no_amount', [
            '{amount}' => (string) $entered,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Delivery;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionRequest;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\FieldType\RoleAnswers;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shop\Application\Shipping\PickupPoint;
use Yiggle\Hive\Shop\Application\Shipping\PickupPointSearch;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServices;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;

/**
 * The pick-up points near the customer, for a delivery method that goes to one.
 *
 * @internal
 */
final readonly class PickupPointChoices
{
    public function __construct(
        private ShippingServices $services,
        private DeliveryCountry $country,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param SourceOption $option of the method itself
     *
     * @return list<SourceOption> none while the customer's postal code is not known, or the service does not answer
     */
    public function near(DeliveryMethod $method, SourceOption $option, OptionRequest $request): array
    {
        $choice = $method->getShipping();
        $search = $request->form === null || $request->answers === null ? null : $this->search($request->form, $request->answers);
        if ($choice === null || $search === null) {
            return [];
        }

        return array_map(function (PickupPoint $point) use ($method, $option, $request): SourceOption {
            $hint = Joined::with(' · ', [$option->hint, $this->distance($point->meters, $request->locale)]);

            return new SourceOption(new DeliveryChoice($method->getId(), $point->id)->answer(), self::label($option->label, $point), $option->unitMinor, $option->taxCategory, supplyKind: $option->supplyKind)
                ->asSurcharge()
                ->withHint($hint);
        }, $this->services->pickupPoints($choice, $search));
    }

    public static function label(string $method, PickupPoint $point): string
    {
        return mb_strcut($method . ' · ' . $point->text(), 0, SourceOption::MAX_LENGTH);
    }

    /**
     * @param array<string, mixed> $answers per step uuid
     */
    private function search(FormInterface $form, array $answers): ?PickupPointSearch
    {
        $roles = RoleAnswers::of($form, $answers);
        $elsewhere = $roles->text(FieldRole::DeliveryPostalCode, 20);
        $postalCode = $elsewhere ?? $roles->text(FieldRole::BillingPostalCode, 20);

        return $postalCode === null ? null : new PickupPointSearch(
            $this->country->of($form, $answers),
            $postalCode,
            $roles->text($elsewhere === null ? FieldRole::BillingStreet : FieldRole::DeliveryStreet, 160),
            $roles->text($elsewhere === null ? FieldRole::BillingCity : FieldRole::DeliveryCity, 80),
        );
    }

    private function distance(?int $meters, string $locale): ?string
    {
        if ($meters === null) {
            return null;
        }
        $number = \NumberFormatter::create($locale, \NumberFormatter::DECIMAL);
        $number?->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 1);

        return $meters < 1000
            ? $this->translator->trans('yiggle_hive.shop.delivery.meters', [
                '%count%' => max(10, (int) round($meters / 10) * 10),
            ], 'yiggle_hive', $locale)
            : $this->translator->trans('yiggle_hive.shop.delivery.kilometers', [
                '%count%' => (string) $number?->format($meters / 1000),
            ], 'yiggle_hive', $locale);
    }
}

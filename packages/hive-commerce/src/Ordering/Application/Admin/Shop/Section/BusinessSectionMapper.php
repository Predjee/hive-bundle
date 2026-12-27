<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Shop\Section;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\Intl\Countries;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsInput;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsSectionMapperInterface;
use Yiggle\Hive\Ordering\Domain\Model\Shop\BusinessDetails;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Shared\Domain\Tax\TaxJurisdiction;
use Yiggle\Hive\Tax\Domain\Model\VatNumber;

/**
 * First, because the bank account depends on the country it sets.
 *
 * @internal
 */
#[AsTaggedItem(priority: 40)]
final readonly class BusinessSectionMapper implements ShopSettingsSectionMapperInterface
{
    #[\Override]
    public function apply(ShopSettings $settings, ShopSettingsInput $input): void
    {
        $current = $settings->business();
        $business = $current->withAddress(
            $input->textOr('companyName', 120, $current->companyName()),
            $input->textOr('address', 160, $current->address()),
            $input->textOr('postalCode', 20, $current->postalCode()),
            $input->textOr('city', 80, $current->city()),
        );
        $home = self::home($current, $input);
        $business = $business->withHome($home, self::taxNumber($current, $input, $home->country));

        if ($input->has('chamberOfCommerceNumber')) {
            $number = $input->text('chamberOfCommerceNumber', 20);
            if ($number !== null && preg_match('/^[A-Za-z0-9 .\/-]+$/', $number) !== 1) {
                throw ShopSettingsInput::invalid('chamberOfCommerceNumber', 'chamber_of_commerce_number');
            }
            $business = $business->withChamberOfCommerceNumber($number);
        }

        $settings->changeBusiness($business);
        self::applyTimeZone($settings, $input);
    }

    #[\Override]
    public function read(ShopSettings $settings): array
    {
        $business = $settings->business();

        return [
            'companyName' => $business->companyName(),
            'address' => $business->address(),
            'postalCode' => $business->postalCode(),
            'city' => $business->city(),
            'country' => $business->country(),
            'subdivision' => $business->jurisdiction()->subdivision,
            'taxNumber' => $business->taxNumber(),
            'chamberOfCommerceNumber' => $business->chamberOfCommerceNumber(),
            'timeZone' => $settings->getGivenTimeZone(),
        ];
    }

    private static function applyTimeZone(ShopSettings $settings, ShopSettingsInput $input): void
    {
        if (! $input->has('timeZone')) {
            return;
        }
        $zone = $input->text('timeZone', 64);
        if ($zone !== null && ! \in_array($zone, \DateTimeZone::listIdentifiers(), true)) {
            throw ShopSettingsInput::invalid('timeZone', 'time_zone');
        }
        $settings->changeTimeZone($zone === null ? null : new \DateTimeZone($zone));
    }

    private static function home(BusinessDetails $current, ShopSettingsInput $input): TaxJurisdiction
    {
        $country = $input->has('country') ? $input->string('country') : $current->country();
        if (preg_match('/^[A-Z]{2}$/D', $country) !== 1 || ! Countries::exists($country)) {
            throw ShopSettingsInput::invalid('country', 'country');
        }
        $subdivision = $input->has('subdivision') ? $input->text('subdivision', 3) : $current->jurisdiction()->subdivision;
        if ($subdivision === null) {
            return TaxJurisdiction::country($country);
        }

        try {
            return TaxJurisdiction::subdivision($country, strtoupper($subdivision));
        } catch (\InvalidArgumentException) {
            throw ShopSettingsInput::invalid('subdivision', 'subdivision');
        }
    }

    /**
     * A VAT number where the country has them, elsewhere any number as the tax office writes it.
     */
    private static function taxNumber(BusinessDetails $current, ShopSettingsInput $input, string $country): ?string
    {
        $number = $input->has('taxNumber') ? $input->text('taxNumber', BusinessDetails::MAX_TAX_NUMBER_LENGTH) : $current->taxNumber();
        if ($number === null) {
            return null;
        }
        if (\in_array($country, VatNumber::countries(), true)) {
            return (VatNumber::tryFrom($number, $country) ?? throw ShopSettingsInput::invalid('taxNumber', 'vat_number'))->value;
        }
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9 .\/-]*$/D', $number) !== 1) {
            throw ShopSettingsInput::invalid('taxNumber', 'tax_number');
        }

        return $number;
    }
}

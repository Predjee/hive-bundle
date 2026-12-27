<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Shop\Section;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsDataMapper;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsInput;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsSectionMapperInterface;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Model\Shop\TaxProfile;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Tax\Domain\Model\NonEuVatCountry;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;

/**
 * Whether tax is charged, the VAT number check, the EU threshold, registrations outside the EU, and the buyers and region
 * the forms sell to unless they say otherwise.
 *
 * @internal
 */
#[AsTaggedItem(priority: 20)]
final readonly class TaxSectionMapper implements ShopSettingsSectionMapperInterface
{
    #[\Override]
    public function apply(ShopSettings $settings, ShopSettingsInput $input): void
    {
        $tax = $settings->tax();
        if ($input->has('taxStatus')) {
            $tax = $tax->withTaxCharged(self::choice($input, 'taxStatus', ShopSettingsDataMapper::TAX_CHARGED, ShopSettingsDataMapper::TAX_NOT_CHARGED, 'tax_status'));
        }
        if ($input->has('checkVatNumbers')) {
            $tax = $tax->withVatNumberCheck($input->value('checkVatNumbers') === true);
        }
        // No answer keeps it unanswered; it is only asked while the shop or a form sells abroad.
        if ($input->value('euThreshold') !== null) {
            $tax = $tax->withEuThreshold(self::choice($input, 'euThreshold', ShopSettingsDataMapper::ABOVE_THRESHOLD, ShopSettingsDataMapper::BELOW_THRESHOLD, 'eu_threshold'));
        }
        if ($input->has('vatRegistrations')) {
            $tax = $tax->withVatRegistrationsOutsideEu(self::vatRegistrations($input->value('vatRegistrations')));
        }
        $settings->changeTax(self::withCustomers($tax, $input));
    }

    #[\Override]
    public function read(ShopSettings $settings): array
    {
        $tax = $settings->tax();

        return [
            'taxStatus' => $tax->chargesTax() ? ShopSettingsDataMapper::TAX_CHARGED : ShopSettingsDataMapper::TAX_NOT_CHARGED,
            'checkVatNumbers' => $tax->checksVatNumbers(),
            'buyers' => $tax->buyers()->value,
            'salesRegion' => $tax->salesRegion()->value,
            'euThreshold' => match (true) {
                ! $tax->hasAnsweredEuThreshold() => null,
                $tax->isAboveEuThreshold() => ShopSettingsDataMapper::ABOVE_THRESHOLD,
                default => ShopSettingsDataMapper::BELOW_THRESHOLD,
            },
            'vatRegistrations' => $tax->vatRegistrationsOutsideEu(),
        ];
    }

    private static function choice(ShopSettingsInput $input, string $property, string $yes, string $no, string $error): bool
    {
        return match ($input->value($property)) {
            $yes => true,
            $no => false,
            default => throw ShopSettingsInput::invalid($property, $error),
        };
    }

    /**
     * A missing answer keeps what is stored.
     */
    private static function withCustomers(TaxProfile $tax, ShopSettingsInput $input): TaxProfile
    {
        $buyers = $input->has('buyers')
            ? (\is_string($input->value('buyers')) ? Buyers::tryFrom($input->value('buyers')) : null) ?? throw ShopSettingsInput::invalid('buyers', 'buyers')
            : $tax->buyers();
        $region = $input->has('salesRegion')
            ? (\is_string($input->value('salesRegion')) ? SalesRegion::tryFrom($input->value('salesRegion')) : null) ?? throw ShopSettingsInput::invalid('salesRegion', 'sales_region')
            : $tax->salesRegion();

        return $tax->withCustomers($buyers, $region);
    }

    /**
     * @return list<NonEuVatCountry>
     */
    private static function vatRegistrations(mixed $value): array
    {
        if ($value === null) {
            return [];
        }
        if (! \is_array($value) || ! array_is_list($value)) {
            throw ShopSettingsInput::invalid('vatRegistrations', 'vat_registrations');
        }

        return array_map(static fn (mixed $code): NonEuVatCountry => (\is_string($code) ? NonEuVatCountry::tryFrom($code) : null)
            ?? throw ShopSettingsInput::invalid('vatRegistrations', 'vat_registrations'), $value);
    }
}

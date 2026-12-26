<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Shop;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;

/**
 * The shop settings form as one document: each section mapper reads and checks its own fields, in their order.
 *
 * @internal
 */
final readonly class ShopSettingsDataMapper
{
    public const string TAX_CHARGED = 'charged';

    public const string TAX_NOT_CHARGED = 'not_charged';

    public const string ABOVE_THRESHOLD = 'above';

    public const string BELOW_THRESHOLD = 'below';

    /**
     * Read-only: the cross-border questions matter even while the shop sells at home.
     */
    public const string FORMS_SELL_ABROAD = 'formsSellAbroad';

    /**
     * Read-only: VAT numbers can be checked even while the shop sells to consumers only.
     */
    public const string FORMS_SELL_TO_BUSINESSES = 'formsSellToBusinesses';

    /**
     * Read-only: the seller countries whose tax regime asks for the state or province.
     */
    public const string REGION_COUNTRIES = 'regionCountries';

    /**
     * Read-only: the seller countries whose banks only take an IBAN.
     */
    public const string SEPA_COUNTRIES = 'sepaCountries';

    /**
     * @param iterable<ShopSettingsSectionMapperInterface> $sections
     */
    public function __construct(
        #[AutowireIterator(ShopSettingsSectionMapperInterface::class)]
        private iterable $sections,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     *
     * @throws InvalidShopSettings
     */
    public function apply(ShopSettings $settings, array $data): void
    {
        $input = new ShopSettingsInput($data);
        foreach ($this->sections as $section) {
            $section->apply($settings, $input);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function read(ShopSettings $settings): array
    {
        $values = [];
        foreach ($this->sections as $section) {
            $values = [...$values, ...$section->read($settings)];
        }

        return $values;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ShopSettings;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Tax\Application\Admin\SellerTaxRateSchedule;
use Yiggle\Hive\Tax\Application\Official\ShopTaxRateFindings;

/**
 * The VAT rates of the seller's country, and where they differ from the official ones.
 *
 * @internal
 */
final readonly class ShopTaxRatesDocument
{
    public function __construct(
        private ShopSettingsRepositoryInterface $settings,
        private SellerTaxRateSchedule $taxRates,
        private ShopTaxRateFindings $findings,
        private SecurityCheckerInterface $securityChecker,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function current(): array
    {
        $settings = $this->settings->find() ?? new ShopSettings();
        $country = $settings->business()->country();

        return [
            'country' => $country,
            'chargesTax' => $settings->tax()->chargesTax(),
            'canEdit' => $this->securityChecker->hasPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT),
            'categories' => $this->taxRates->of($country),
            'types' => $this->taxRates->types($country),
            'findings' => $this->findings->rows(),
        ];
    }
}

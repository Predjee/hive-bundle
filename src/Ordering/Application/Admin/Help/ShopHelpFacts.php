<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Help;

use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsSummaries;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFact;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFactsProviderInterface;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpLink;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpSubject;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpView;

/**
 * The seller's details every invoice and receipt names, and how many it still lacks.
 *
 * @internal
 */
final readonly class ShopHelpFacts implements HelpFactsProviderInterface
{
    private const string KEY = 'yiggle_hive.help.facts.shop.';

    private const int REQUIRED_DETAILS = 6;

    public function __construct(
        private ShopSettingsRepositoryInterface $shop,
    ) {
    }

    #[\Override]
    public function views(): array
    {
        return [new HelpView(OrderingAdminKeys::SHOP_SETTINGS_VIEW . '.details', OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT)];
    }

    #[\Override]
    public function facts(string $view, HelpSubject $subject): array
    {
        return [$this->sellerDetails()];
    }

    /**
     * Also told on the screens that print these details.
     */
    public function sellerDetails(): HelpFact
    {
        $settings = $this->shop->find();
        $missing = $settings instanceof ShopSettings ? \count(ShopSettingsSummaries::missingDetails($settings)) : self::REQUIRED_DETAILS;

        return HelpFact::of(self::KEY . 'seller_details', [
            'missing' => $missing,
        ])->withLink(new HelpLink(OrderingAdminKeys::SHOP_SETTINGS_VIEW, OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, 'yiggle_hive.help.open.shop_settings'));
    }
}

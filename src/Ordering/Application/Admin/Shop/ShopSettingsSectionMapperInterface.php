<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Shop;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;

/**
 * Reads and checks the fields of one section of the shop settings form. Every value is checked here, whatever the admin
 * form allowed; a missing key keeps the stored value.
 *
 * @internal
 */
#[AutoconfigureTag(self::TAG)]
interface ShopSettingsSectionMapperInterface
{
    public const string TAG = 'yiggle_hive.shop_settings_section_mapper';

    /**
     * @throws InvalidShopSettings
     */
    public function apply(ShopSettings $settings, ShopSettingsInput $input): void;

    /**
     * @return array<string, mixed>
     */
    public function read(ShopSettings $settings): array;
}

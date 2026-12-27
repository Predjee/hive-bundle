<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Brand;

use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * The way from a screen that uses the house style to the screen that sets it. The field is in the cached metadata for
 * everyone; the flag a section reads per user shows it only to whom may open the house style. Without Sulu's security
 * nothing is withheld.
 *
 * @internal
 */
final readonly class HouseStyleLink
{
    public function __construct(
        private ?HouseStyleAccessInterface $access = null,
    ) {
    }

    public function add(SettingsSectionBuilder $section, string $flag): void
    {
        $section->field($flag . 'Link', 'hive_view_link')
            ->visibleIf($flag . ' == true')
            ->param('view', BrandAdminKeys::VIEW)
            ->param('label', 'yiggle_hive.brand.house_style.open');
    }

    public function canOpen(): bool
    {
        return $this->access?->canOpen() ?? true;
    }
}

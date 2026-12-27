<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Branding;

use Yiggle\Hive\Shared\Domain\Brand\Brand;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandRadius;

/**
 * The brand under the names mail templates read as `theme`. Mails derive a lighter text and a stronger border, as the
 * form's stylesheet derives its own; mail clients load no fonts, so a font is its family with the fallback.
 *
 * @internal
 */
final class BrandMailTheme
{
    private function __construct()
    {
    }

    /**
     * @return array<string, string|int>
     */
    public static function of(Brand $brand): array
    {
        $theme = [];
        foreach (BrandColorRole::cases() as $role) {
            $theme[$role->value] = $brand->colors->get($role)->hex;
        }
        $surface = $brand->colors->get(BrandColorRole::Surface);
        $text = $brand->colors->get(BrandColorRole::Text);
        $theme['subtle'] = $brand->colors->get(BrandColorRole::Muted)->mixedWith($surface, 0.35)->hex;
        $theme['border_strong'] = $brand->colors->get(BrandColorRole::Border)->mixedWith($text, 0.1)->hex;
        $theme['font_body'] = $brand->typography->body->stack();
        $theme['font_heading'] = $brand->typography->heading->stack();
        foreach (BrandRadius::cases() as $radius) {
            $theme[$radius->mailToken()] = $brand->radii->get($radius);
        }

        return $theme;
    }
}

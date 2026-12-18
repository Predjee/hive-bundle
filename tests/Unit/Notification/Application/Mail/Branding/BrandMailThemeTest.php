<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Notification\Application\Mail\Branding;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Notification\Application\Mail\Branding\BrandMailTheme;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandDefaults;
use Yiggle\Hive\Shared\Domain\Brand\BrandRadius;

final class BrandMailThemeTest extends TestCase
{
    public function testEveryTokenHasItsMailName(): void
    {
        $theme = BrandMailTheme::of(BrandDefaults::brand());

        foreach (BrandColorRole::cases() as $role) {
            self::assertSame(BrandDefaults::COLORS[$role->value], $theme[$role->value], $role->value);
        }
        foreach (BrandRadius::cases() as $radius) {
            self::assertSame(BrandDefaults::RADII[$radius->value], $theme[$radius->mailToken()]);
        }
        self::assertSame(['primary', 'on_primary', 'primary_text', 'text', 'muted', 'border', 'surface', 'background', 'danger', 'subtle', 'border_strong', 'font_body', 'font_heading', 'radius_sm', 'radius_md', 'radius_lg'], array_keys($theme));
    }

    public function testTheLighterTextAndStrongerBorderFollowTheBrand(): void
    {
        $theme = BrandMailTheme::of(BrandDefaults::brand());

        self::assertSame('#9aa5b4', $theme['subtle']);
        self::assertSame('#cdd3dc', $theme['border_strong']);
    }
}

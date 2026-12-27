<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Domain\Brand;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandDefaults;

/**
 * The defaults are the form stylesheet's own values, so a form without a brand renders unchanged.
 */
final class BrandTokensTest extends TestCase
{
    public function testEveryColourIsAPropertyOfTheFormStylesheetWithTheDefaultValue(): void
    {
        $css = (string) file_get_contents(__DIR__ . '/../../../../../packages/hive-core/assets/styles/hive.css');

        foreach (BrandColorRole::cases() as $role) {
            self::assertMatchesRegularExpression(
                '/' . preg_quote($role->cssProperty(), '/') . ':\s*' . BrandDefaults::COLORS[$role->value] . ';/i',
                $css,
                $role->value,
            );
        }
    }
}

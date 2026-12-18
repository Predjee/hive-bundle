<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Form\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormBrand;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandLogo;
use Yiggle\Hive\Shared\Domain\Brand\InvalidBrand;

final class FormBrandTest extends TestCase
{
    public function testItSetsOnlyThePrimaryColourAndTheLogo(): void
    {
        $brand = new FormBrand(new Form('form'));
        $brand->rebrand(BrandColor::fromHex('#0F766E'), BrandLogo::fromMedia(3));

        $overrides = $brand->overrides();

        self::assertSame(['primary'], array_keys($overrides->colors));
        self::assertSame('#0f766e', $overrides->colors['primary']->hex);
        self::assertSame(3, $overrides->logo?->mediaId);
    }

    public function testAnEmptyBrandFollowsTheHouseStyle(): void
    {
        $brand = new FormBrand(new Form('form'));
        $brand->rebrand(null, null);

        self::assertSame([], $brand->overrides()->colors);
        self::assertNull($brand->overrides()->logo);
    }

    public function testALogoByPathIsRefused(): void
    {
        $this->expectException(InvalidBrand::class);
        new FormBrand(new Form('form'))->rebrand(null, BrandLogo::fromPath('/logo.svg'));
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Check;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Infrastructure\Check\BrandContrastCheck;
use Yiggle\Hive\Tests\Support\Shared\TestBrands;

final class BrandContrastCheckTest extends TestCase
{
    public function testTheColoursOfTheBundleCanBeRead(): void
    {
        self::assertSame(CheckStatus::Ok, new BrandContrastCheck(TestBrands::resolver())->check()[0]->status);
    }

    public function testAButtonNobodyCanReadIsNamed(): void
    {
        [$result] = new BrandContrastCheck(TestBrands::resolver([
            'primary' => '#d9674a',
            'on_primary' => '#ffffff',
        ]))->check();

        self::assertSame(CheckStatus::Warning, $result->status);
        self::assertStringContainsString('on_primary on primary (3.5)', $result->message);
    }

    public function testABrandColourAloneGetsATextThatCanBeRead(): void
    {
        self::assertSame(CheckStatus::Ok, new BrandContrastCheck(TestBrands::resolver([
            'primary' => '#d9674a',
        ]))->check()[0]->status);
    }
}

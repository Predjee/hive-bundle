<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Domain\Model\Layout;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBrand;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutViolation;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandDefaults;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;
use Yiggle\Hive\Shared\Domain\Brand\BrandFontFallback;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;

final class InvoiceBrandTest extends TestCase
{
    public function testTheAccentIsTheBrandsTextInThePrimaryColour(): void
    {
        $brand = InvoiceBrand::of(BrandDefaults::brand());

        self::assertSame(BrandDefaults::COLORS['primary_text'], $brand->accent);
        self::assertSame('DejaVu Sans', $brand->body->family, 'The reader\'s system font is no font dompdf knows.');
    }

    public function testAnAccentTooLightToReadOnPaperIsRefused(): void
    {
        try {
            InvoiceBrand::of(BrandDefaults::brand()->withOverrides(new BrandOverrides(colors: [
                'primary_text' => BrandColor::fromHex('#a3c644'),
            ])));
            self::fail('A light accent was accepted.');
        } catch (InvalidInvoiceLayout $invalid) {
            self::assertSame(InvoiceLayoutViolation::ACCENT_COLOR, $invalid->violations[0]->message);
        }
    }

    public function testOnlyTrueTypeFilesAreKept(): void
    {
        $font = BrandFont::hosted('inter', 'Inter', BrandFontFallback::SansSerif, '/fonts/inter.woff2', '/fonts/inter-bold.ttf');

        $brand = InvoiceBrand::of(BrandDefaults::brand()->withOverrides(new BrandOverrides(headingFont: $font)));

        self::assertNull($brand->heading->regularFile);
        self::assertSame('/fonts/inter-bold.ttf', $brand->heading->boldFile);
        self::assertTrue($brand->equals(InvoiceBrand::fromArray($brand->toArray())));
    }
}

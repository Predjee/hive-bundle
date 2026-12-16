<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Domain\Model\Layout;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\AccentColor;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutViolation;

final class AccentColorTest extends TestCase
{
    #[DataProvider('readable')]
    public function testAColourReadableOnWhiteIsAccepted(string $hex): void
    {
        self::assertGreaterThanOrEqual(AccentColor::MINIMUM_CONTRAST, AccentColor::fromHex($hex)->contrastAgainstWhite());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function readable(): iterable
    {
        yield 'dark amber' => ['#B45309'];
        yield 'black' => ['#000000'];
        yield 'just enough grey, 4.54:1' => ['#767676'];
        yield 'lower case' => ['#1d4ed8'];
    }

    #[DataProvider('refused')]
    public function testAColourTooLightOrNotAColourIsRefused(string $hex): void
    {
        try {
            AccentColor::fromHex($hex);
            self::fail('The colour was accepted.');
        } catch (InvalidInvoiceLayout $invalid) {
            self::assertSame('style.accentColor', $invalid->violations[0]->path);
            self::assertSame(InvoiceLayoutViolation::ACCENT_COLOR, $invalid->violations[0]->message);
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refused(): iterable
    {
        yield 'brand amber' => ['#F5A524'];
        yield 'just too light grey, 4.48:1' => ['#777777'];
        yield 'white' => ['#FFFFFF'];
        yield 'short hex' => ['#000'];
        yield 'no hash' => ['B45309'];
        yield 'css injection' => ['#B45309; background: red'];
    }

    public function testTheHexIsStoredInUpperCase(): void
    {
        self::assertSame('#1D4ED8', AccentColor::fromHex('#1d4ed8')->hex);
    }
}

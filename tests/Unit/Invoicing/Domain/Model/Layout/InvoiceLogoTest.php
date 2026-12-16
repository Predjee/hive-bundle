<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Domain\Model\Layout;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLogo;

final class InvoiceLogoTest extends TestCase
{
    public function testThePngTypeComesFromTheBytes(): void
    {
        self::assertSame(InvoiceLogo::PNG, InvoiceLogo::fromBytes("\x89PNG\r\n\x1a\n" . 'rest')->type);
    }

    public function testTheJpegTypeComesFromTheBytes(): void
    {
        self::assertSame(InvoiceLogo::JPEG, InvoiceLogo::fromBytes("\xFF\xD8\xFF\xE0" . 'rest')->type);
    }

    public function testALogoOfExactlyTheLimitIsAccepted(): void
    {
        $bytes = "\x89PNG\r\n\x1a\n" . str_repeat('x', InvoiceLogo::MAX_BYTES - 8);

        self::assertSame(InvoiceLogo::MAX_BYTES, \strlen(InvoiceLogo::fromBytes($bytes)->bytes));
    }

    #[DataProvider('refused')]
    public function testAnythingElseIsRefused(string $bytes): void
    {
        $this->expectException(InvalidInvoiceLayout::class);

        InvoiceLogo::fromBytes($bytes);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refused(): iterable
    {
        yield 'empty' => [''];
        yield 'gif' => ['GIF89arest'];
        yield 'svg, which could carry script' => ['<svg xmlns="http://www.w3.org/2000/svg"/>'];
        yield 'one byte over the limit' => ["\x89PNG\r\n\x1a\n" . str_repeat('x', InvoiceLogo::MAX_BYTES - 7)];
    }
}

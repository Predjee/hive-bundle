<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Invoicing;

use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLogoSourceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutViolation;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLogo;

/**
 * Media item 1 is a one-pixel PNG, media item 2 a text file; any other is missing.
 */
final class FakeInvoiceLogoSource implements InvoiceLogoSourceInterface
{
    public const int PNG = 1;

    public const int TEXT_FILE = 2;

    public const string PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    #[\Override]
    public function fromMedia(int $mediaId): InvoiceLogo
    {
        return match ($mediaId) {
            self::PNG => InvoiceLogo::fromBytes((string) base64_decode(self::PNG_BASE64, true)),
            self::TEXT_FILE => InvoiceLogo::fromBytes('just text'),
            default => throw InvalidInvoiceLayout::at('style.logo', InvoiceLayoutViolation::LOGO),
        };
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Bacon;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Yiggle\Hive\Invoicing\Application\Layout\QrCodeRendererInterface;

/**
 * Renders nothing unless `bacon/bacon-qr-code` is installed.
 *
 * @internal
 */
final readonly class BaconQrCodeRenderer implements QrCodeRendererInterface
{
    private const int SIZE = 300;

    #[\Override]
    public function isAvailable(): bool
    {
        return class_exists(Writer::class);
    }

    #[\Override]
    public function svgDataUri(string $text): ?string
    {
        if (! $this->isAvailable()) {
            return null;
        }

        // Medium error correction and UTF-8 are what EPC069-12 asks of a payment code.
        $writer = new Writer(new ImageRenderer(new RendererStyle(self::SIZE), new SvgImageBackEnd()));

        return 'data:image/svg+xml;base64,' . base64_encode($writer->writeString($text, 'UTF-8', ErrorCorrectionLevel::M()));
    }
}

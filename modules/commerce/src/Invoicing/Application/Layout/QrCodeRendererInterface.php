<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout;

/**
 * @internal
 */
interface QrCodeRendererInterface
{
    /**
     * @return string|null an SVG data URI, null when no QR code library is installed
     */
    public function svgDataUri(string $text): ?string;

    public function isAvailable(): bool;
}

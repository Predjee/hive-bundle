<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

use Yiggle\Hive\Catalog\Domain\Model\Labels;

/**
 * @api
 */
final readonly class ShippingLabel
{
    public const string PNG = 'image/png';

    public const string PDF = 'application/pdf';

    /**
     * @param string $reference what the service knows the parcel by, for its news and to cancel it; at most 100 characters
     * @param string $content   the file itself. Labels as PNG print together on one page, a PDF opens by itself
     */
    public function __construct(
        public string $reference,
        public string $content,
        public string $mimeType = self::PNG,
        public ?string $trackingNumber = null,
        public ?string $trackingUrl = null,
    ) {
    }
}

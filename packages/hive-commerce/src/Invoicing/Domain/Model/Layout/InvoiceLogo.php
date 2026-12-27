<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * Copied into the layout version instead of pointing to a media item, so replacing that item never changes an
 * invoice already issued. The type comes from the file's own bytes, never from what the browser says it is.
 *
 * @internal
 */
final readonly class InvoiceLogo
{
    public const int MAX_BYTES = 500 * 1024;

    public const string PNG = 'image/png';

    public const string JPEG = 'image/jpeg';

    private const array SIGNATURES = [
        self::PNG => "\x89PNG\r\n\x1a\n",
        self::JPEG => "\xFF\xD8\xFF",
    ];

    private function __construct(
        public string $bytes,
        public string $type,
    ) {
    }

    public static function fromBytes(string $bytes): self
    {
        if ($bytes !== '' && \strlen($bytes) <= self::MAX_BYTES) {
            foreach (self::SIGNATURES as $type => $signature) {
                if (str_starts_with($bytes, $signature)) {
                    return new self($bytes, $type);
                }
            }
        }

        throw InvalidInvoiceLayout::at('style.logo', InvoiceLayoutViolation::LOGO);
    }
}

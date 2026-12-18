<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * An image from the media library, or one the host serves under a public path.
 *
 * @api
 */
final readonly class BrandLogo
{
    private const string PATH_PATTERN = '#^(/|https://)[^\s"\'<>]+$#D';

    private function __construct(
        public ?int $mediaId,
        public ?string $path,
        public string $alt,
    ) {
    }

    public static function fromMedia(int $mediaId, string $alt = ''): self
    {
        $mediaId > 0 || throw new InvalidBrand('A logo from the media library needs a media id.');

        return new self($mediaId, null, trim($alt));
    }

    /**
     * A path from the site root ("/images/logo.svg") or an https URL.
     */
    public static function fromPath(string $path, string $alt = ''): self
    {
        preg_match(self::PATH_PATTERN, $path) === 1
            || throw new InvalidBrand(\sprintf('The logo "%s" must be a path like "/images/logo.svg" or an https URL.', $path));

        return new self(null, $path, trim($alt));
    }
}

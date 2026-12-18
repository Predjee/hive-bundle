<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * Only `#rrggbb`: the value ends up in style attributes, stylesheets and PDFs.
 *
 * @api
 */
final readonly class BrandColor
{
    private const string PATTERN = '/^#[0-9a-f]{6}$/D';

    private function __construct(
        public string $hex,
    ) {
    }

    public static function fromHex(string $hex): self
    {
        $hex = strtolower(trim($hex));
        if (preg_match(self::PATTERN, $hex) !== 1) {
            throw new InvalidBrand(\sprintf('"%s" is not a colour like "#0f172a".', $hex));
        }

        return new self($hex);
    }

    public function equals(self $other): bool
    {
        return $this->hex === $other->hex;
    }
}

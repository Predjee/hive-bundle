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

    /**
     * Moved towards another colour by a share between 0 (unchanged) and 1 (the other colour).
     */
    public function mixedWith(self $other, float $share): self
    {
        $share = max(0.0, min(1.0, $share));
        $theirs = $other->channels();

        return new self('#' . implode('', array_map(
            static fn (int $mine, int $their): string => str_pad(dechex((int) round($mine + ($their - $mine) * $share)), 2, '0', \STR_PAD_LEFT),
            $this->channels(),
            $theirs,
        )));
    }

    /**
     * @return list<int> red, green and blue, 0 to 255
     */
    public function channels(): array
    {
        return array_map(static fn (string $pair): int => (int) hexdec($pair), str_split(substr($this->hex, 1), 2));
    }
}

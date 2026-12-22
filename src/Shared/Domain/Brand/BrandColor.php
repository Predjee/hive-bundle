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
    public const float READABLE = 4.5;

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
     * Readable as text on white paper and cards: the WCAG 2.2 minimum for body text.
     */
    public function readsOnWhite(): bool
    {
        return $this->contrastAgainst(new self('#ffffff')) >= self::READABLE;
    }

    /**
     * The WCAG 2.2 contrast ratio, from 1 to 21.
     */
    public function contrastAgainst(self $other): float
    {
        [$lighter, $darker] = [max($this->luminance(), $other->luminance()), min($this->luminance(), $other->luminance())];

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * @return list<int> red, green and blue, 0 to 255
     */
    public function channels(): array
    {
        return array_map(static fn (string $pair): int => (int) hexdec($pair), str_split(substr($this->hex, 1), 2));
    }

    private function luminance(): float
    {
        [$red, $green, $blue] = array_map(
            static function (int $channel): float {
                $value = $channel / 255;

                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            },
            $this->channels(),
        );

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }
}

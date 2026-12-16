<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * Colours headings and rules, so it must stay readable as text: at least 4.5:1 against white (WCAG 2.2, AA).
 *
 * @internal
 */
final readonly class AccentColor
{
    public const float MINIMUM_CONTRAST = 4.5;

    private function __construct(
        public string $hex,
    ) {
    }

    public static function fromHex(string $hex): self
    {
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $hex) !== 1) {
            throw InvalidInvoiceLayout::at('style.accentColor', InvoiceLayoutViolation::ACCENT_COLOR);
        }
        $color = new self(strtoupper($hex));
        if ($color->contrastAgainstWhite() < self::MINIMUM_CONTRAST) {
            throw InvalidInvoiceLayout::at('style.accentColor', InvoiceLayoutViolation::ACCENT_COLOR);
        }

        return $color;
    }

    public function contrastAgainstWhite(): float
    {
        return 1.05 / ($this->relativeLuminance() + 0.05);
    }

    private function relativeLuminance(): float
    {
        [$red, $green, $blue] = array_map(
            static function (string $channel): float {
                $value = hexdec($channel) / 255;

                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            },
            str_split(substr($this->hex, 1), 2),
        );

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }
}

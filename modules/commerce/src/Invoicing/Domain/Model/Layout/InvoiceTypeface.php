<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

use Yiggle\Hive\Shared\Domain\Brand\BrandFont;

/**
 * A font as an invoice keeps it. Only TrueType files: dompdf reads no other format, and without one the invoice
 * falls back to the font's generic family.
 *
 * @internal
 */
final readonly class InvoiceTypeface
{
    private function __construct(
        public string $family,
        public string $fallback,
        public ?string $regularFile,
        public ?string $boldFile,
    ) {
    }

    public static function of(BrandFont $font): self
    {
        $trueType = static fn (?string $file): ?string => $file !== null && str_ends_with($file, '.ttf') ? $file : null;

        return new self(
            $font->name === BrandFont::SYSTEM ? BrandFont::builtIn()[BrandFont::MODERN]->family : $font->family,
            $font->fallback->value,
            $trueType($font->regularFile),
            $trueType($font->boldFile),
        );
    }

    /**
     * @param array<mixed> $face
     */
    public static function fromArray(array $face): self
    {
        $text = static fn (mixed $value): ?string => \is_string($value) && $value !== '' ? $value : null;

        return new self(
            $text($face['family'] ?? null) ?? 'DejaVu Sans',
            $text($face['fallback'] ?? null) ?? 'sans-serif',
            $text($face['regular'] ?? null),
            $text($face['bold'] ?? null),
        );
    }

    /**
     * @return array{family: string, fallback: string, regular: string|null, bold: string|null}
     */
    public function toArray(): array
    {
        return [
            'family' => $this->family,
            'fallback' => $this->fallback,
            'regular' => $this->regularFile,
            'bold' => $this->boldFile,
        ];
    }
}

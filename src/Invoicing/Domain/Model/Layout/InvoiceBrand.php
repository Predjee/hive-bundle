<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

use Yiggle\Hive\Shared\Domain\Brand\Brand;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;

/**
 * The house style as a layout version keeps it, so an issued invoice looks the same after the brand changes. The
 * accent colours headings, rules and totals as text, so it is the brand's text in the primary colour and must stay
 * readable on paper: at least 4.5:1 against white (WCAG 2.2, AA).
 *
 * @internal
 */
final readonly class InvoiceBrand
{
    public const float MINIMUM_CONTRAST = 4.5;

    private function __construct(
        public string $accent,
        public InvoiceTypeface $body,
        public InvoiceTypeface $heading,
    ) {
    }

    /**
     * @throws InvalidInvoiceLayout when the accent is too light to read
     */
    public static function of(Brand $brand): self
    {
        $accent = $brand->colors->get(BrandColorRole::PrimaryText);
        if ($accent->contrastAgainst(BrandColor::fromHex('#ffffff')) < self::MINIMUM_CONTRAST) {
            throw InvalidInvoiceLayout::at('brand.accent', InvoiceLayoutViolation::ACCENT_COLOR);
        }

        return new self($accent->hex, InvoiceTypeface::of($brand->typography->body), InvoiceTypeface::of($brand->typography->heading));
    }

    /**
     * @param array<mixed> $brand
     */
    public static function fromArray(array $brand): self
    {
        $accent = \is_string($brand['accent'] ?? null) ? $brand['accent'] : '#222222';

        return new self(
            BrandColor::fromHex($accent)->hex,
            InvoiceTypeface::fromArray(\is_array($brand['body'] ?? null) ? $brand['body'] : []),
            InvoiceTypeface::fromArray(\is_array($brand['heading'] ?? null) ? $brand['heading'] : []),
        );
    }

    /**
     * @return array{accent: string, body: array{family: string, fallback: string, regular: string|null, bold: string|null}, heading: array{family: string, fallback: string, regular: string|null, bold: string|null}}
     */
    public function toArray(): array
    {
        return [
            'accent' => $this->accent,
            'body' => $this->body->toArray(),
            'heading' => $this->heading->toArray(),
        ];
    }

    public function equals(self $other): bool
    {
        return $this->toArray() === $other->toArray();
    }
}

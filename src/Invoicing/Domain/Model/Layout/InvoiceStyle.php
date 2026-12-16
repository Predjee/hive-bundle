<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * The look, never the content: no style hides a value the law asks for.
 *
 * @internal
 */
final readonly class InvoiceStyle
{
    public function __construct(
        public AccentColor $accentColor,
        public InvoiceFont $font,
        public LocalizedText $footerText,
    ) {
    }

    /**
     * @param array<mixed> $style
     */
    public static function fromArray(array $style): self
    {
        $violations = [];
        $accentColor = $font = $footerText = null;
        try {
            $accentColor = AccentColor::fromHex(\is_string($style['accentColor'] ?? null) ? $style['accentColor'] : '');
        } catch (InvalidInvoiceLayout $invalid) {
            $violations = [...$violations, ...$invalid->violations];
        }
        $font = \is_string($style['font'] ?? null) ? InvoiceFont::tryFrom($style['font']) : null;
        if (! $font instanceof InvoiceFont) {
            $violations[] = new InvoiceLayoutViolation('style.font', InvoiceLayoutViolation::FONT);
        }
        try {
            $footerText = LocalizedText::from($style['footerText'] ?? [], 'style.footerText');
        } catch (InvalidInvoiceLayout $invalid) {
            $violations = [...$violations, ...$invalid->violations];
        }
        if ($violations !== [] || ! $accentColor instanceof AccentColor || ! $font instanceof InvoiceFont || ! $footerText instanceof LocalizedText) {
            throw new InvalidInvoiceLayout($violations !== [] ? $violations : [new InvoiceLayoutViolation('style', InvoiceLayoutViolation::DEFINITION)]);
        }

        return new self($accentColor, $font, $footerText);
    }

    /**
     * @return array{accentColor: string, font: string, footerText: array<string, string>}
     */
    public function toArray(): array
    {
        return [
            'accentColor' => $this->accentColor->hex,
            'font' => $this->font->value,
            'footerText' => $this->footerText->texts,
        ];
    }
}

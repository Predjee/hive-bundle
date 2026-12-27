<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * What a layout adds to the house style: the footer text. The look, never the content: no style hides a value the
 * law asks for.
 *
 * @internal
 */
final readonly class InvoiceStyle
{
    public function __construct(
        public LocalizedText $footerText,
    ) {
    }

    /**
     * @param array<mixed> $style
     *
     * @throws InvalidInvoiceLayout
     */
    public static function fromArray(array $style): self
    {
        return new self(LocalizedText::from($style['footerText'] ?? [], 'style.footerText'));
    }

    /**
     * @return array{footerText: array<string, string>}
     */
    public function toArray(): array
    {
        return [
            'footerText' => $this->footerText->texts,
        ];
    }
}

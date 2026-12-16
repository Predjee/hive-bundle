<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * One text per locale, rendered as plain text: a value never becomes HTML.
 *
 * @internal
 */
final readonly class LocalizedText
{
    public const int MAX_LENGTH = 2000;

    /**
     * @param array<string, string> $texts locale => text, empty texts left out
     */
    private function __construct(
        public array $texts,
    ) {
    }

    public static function empty(): self
    {
        return new self([]);
    }

    public static function from(mixed $texts, string $path): self
    {
        if (! \is_array($texts) || ! self::accepts($texts)) {
            throw InvalidInvoiceLayout::at($path, InvoiceLayoutViolation::TEXT);
        }
        /** @var array<string, string> $texts */
        ksort($texts);

        return new self(array_filter($texts, static fn (string $text): bool => trim($text) !== ''));
    }

    /**
     * A plain string or a map of locale => string, each at most MAX_LENGTH characters.
     */
    public static function accepts(mixed $value): bool
    {
        if (\is_string($value)) {
            return mb_strlen($value) <= self::MAX_LENGTH;
        }
        if (! \is_array($value)) {
            return false;
        }
        foreach ($value as $locale => $text) {
            if (! \is_string($locale) || preg_match('/^[a-z]{2}(_[A-Z]{2})?$/', $locale) !== 1 || ! \is_string($text) || mb_strlen($text) > self::MAX_LENGTH) {
                return false;
            }
        }

        return true;
    }

    /**
     * Falls back to the default locale when the invoice's language has no text.
     */
    public function in(string $locale, string $defaultLocale): string
    {
        return $this->texts[$locale] ?? $this->texts[$defaultLocale] ?? '';
    }
}

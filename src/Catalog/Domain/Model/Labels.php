<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * Texts per locale; a locale without text is left out.
 *
 * @internal
 */
final readonly class Labels
{
    public const int MAX_LENGTH = 255;

    /**
     * @param array<string, string> $texts locale => text
     */
    private function __construct(
        private array $texts,
    ) {
    }

    /**
     * @param array<array-key, mixed> $texts locale => text
     *
     * @throws CatalogRuleViolation
     */
    public static function of(array $texts, int $maxLength = self::MAX_LENGTH): self
    {
        $clean = [];
        foreach ($texts as $locale => $text) {
            $text = \is_string($text) ? trim($text) : '';
            if (! \is_string($locale) || preg_match('/^[a-z]{2,3}(?:_[A-Za-z0-9]{2,8})*$/D', $locale) !== 1 || $text === '') {
                continue;
            }
            if (mb_strlen($text) > $maxLength) {
                throw CatalogRuleViolation::because('yiggle_hive.catalog.error.text_too_long', [
                    '{max}' => $maxLength,
                ]);
            }
            $clean[$locale] = $text;
        }

        return new self($clean);
    }

    /**
     * @param array<array-key, mixed> $texts locale => text
     *
     * @throws CatalogRuleViolation
     */
    public static function required(array $texts): self
    {
        $labels = self::of($texts);
        if ($labels->texts === []) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.label_required');
        }

        return $labels;
    }

    /**
     * The labels with this locale's text; null keeps it, an emptied text removes the locale.
     *
     * @throws CatalogRuleViolation
     */
    public function withText(string $locale, ?string $text, int $maxLength = self::MAX_LENGTH): self
    {
        if ($text === null) {
            return $this;
        }

        return self::of([
            $locale => $text,
        ] + $this->texts, $maxLength);
    }

    public function in(string $locale): ?string
    {
        return $this->texts[$locale] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        return $this->texts;
    }

    /**
     * @return list<string>
     */
    public function locales(): array
    {
        return array_keys($this->texts);
    }

    /**
     * The label in this language, else the first one, so a record is always named.
     */
    public function shownIn(string $locale): string
    {
        return $this->in($locale) ?? $this->first();
    }

    public function first(): string
    {
        return (string) (array_values($this->texts)[0] ?? '');
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * What the shop asks the customer to write for a product, in the words of the editor.
 *
 * @api
 */
final readonly class TextQuestion
{
    public const int LENGTH = 50;

    public const int MAX_LENGTH = 200;

    /**
     * @param non-empty-array<string, string> $labels by locale
     */
    public function __construct(
        private array $labels,
        public int $maxLength = self::LENGTH,
        public bool $required = false,
    ) {
    }

    /**
     * In another language when it was not written in this one.
     */
    public function label(string $locale): string
    {
        return $this->labels[$locale] ?? $this->labels[strtok($locale, '-_')] ?? $this->labels[array_key_first($this->labels)];
    }

    /**
     * @internal
     */
    public function accepts(OwnTexts $texts): bool
    {
        return array_all(array_map(strval(...), array_keys($texts->units)), fn (string $text): bool => mb_strlen($text) <= $this->maxLength && ($text !== '' || ! $this->required));
    }

    /**
     * @internal
     *
     * @param list<string> $texts one for each unit
     */
    public function written(array $texts): OwnTexts
    {
        return OwnTexts::each(array_map(fn (string $text): string => mb_substr(trim($text), 0, $this->maxLength), $texts));
    }
}

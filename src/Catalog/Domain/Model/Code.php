<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * The fixed key of a property, tab, choice or product type, never shown as a label.
 *
 * @internal
 */
final readonly class Code implements \Stringable
{
    public const int MAX_LENGTH = 60;

    private const string PATTERN = '/^[a-z][a-z0-9_]{0,59}$/D';

    private function __construct(
        public string $value,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public static function of(string $value): self
    {
        if (preg_match(self::PATTERN, $value) !== 1) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.invalid_code', [
                '{code}' => $value,
            ]);
        }

        return new self($value);
    }

    /**
     * A code made from a label: `Colour (main)` becomes `colour_main`.
     */
    public static function fromLabel(string $label): self
    {
        $ascii = (string) transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $label);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '_', $ascii), '_');
        $slug = ltrim($slug, '0123456789_');

        return new self(substr($slug === '' ? 'property' : $slug, 0, self::MAX_LENGTH));
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->value;
    }
}

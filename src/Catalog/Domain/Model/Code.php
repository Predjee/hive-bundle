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

    private const string CHOICE_PATTERN = '/^[a-z0-9][a-z0-9_]{0,59}$/D';

    private function __construct(
        public string $value,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public static function of(string $value): self
    {
        return self::matching(self::PATTERN, $value, 'yiggle_hive.catalog.error.invalid_code');
    }

    /**
     * A choice may start with a digit, as sizes and weights do: `38`, `250_g`.
     *
     * @throws CatalogRuleViolation
     */
    public static function ofChoice(string $value): self
    {
        return self::matching(self::CHOICE_PATTERN, $value, 'yiggle_hive.catalog.error.invalid_choice_code');
    }

    /**
     * A code made from a label: `Colour (main)` becomes `colour_main`.
     */
    public static function fromLabel(string $label): self
    {
        $slug = ltrim(self::slug($label), '0123456789_');

        return new self(substr($slug === '' ? 'property' : $slug, 0, self::MAX_LENGTH));
    }

    /**
     * What a label holds of letters and digits, digits first when it starts with them; empty for one without any.
     */
    public static function slug(string $label): string
    {
        $ascii = (string) transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $label);

        return trim(substr(trim((string) preg_replace('/[^a-z0-9]+/', '_', $ascii), '_'), 0, self::MAX_LENGTH), '_');
    }

    /**
     * The code of something new: the one entered, or one made from its label, numbered until it is free.
     *
     * @param \Closure(string): bool $taken
     *
     * @throws CatalogRuleViolation
     */
    public static function chosen(?string $entered, Labels $labels, \Closure $taken): self
    {
        $entered = trim((string) $entered);

        return $entered === '' ? self::free(self::fromLabel($labels->first()), $taken) : self::untaken(self::of($entered), $taken);
    }

    /**
     * The same for a choice.
     *
     * @param \Closure(string): bool $taken
     *
     * @throws CatalogRuleViolation
     */
    public static function chosenForChoice(?string $entered, Labels $labels, \Closure $taken): self
    {
        $entered = trim((string) $entered);
        $slug = self::slug($labels->first());

        return $entered === '' ? self::free(new self($slug === '' ? 'choice' : $slug), $taken) : self::untaken(self::ofChoice($entered), $taken);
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

    private static function matching(string $pattern, string $value, string $error): self
    {
        if (preg_match($pattern, $value) !== 1) {
            throw CatalogRuleViolation::at('code', $error, [
                '{code}' => $value,
            ]);
        }

        return new self($value);
    }

    /**
     * @param \Closure(string): bool $taken
     */
    private static function untaken(self $code, \Closure $taken): self
    {
        if ($taken($code->value)) {
            throw CatalogRuleViolation::at('code', 'yiggle_hive.catalog.error.code_taken', [
                '{code}' => $code->value,
            ]);
        }

        return $code;
    }

    /**
     * @param \Closure(string): bool $taken
     */
    private static function free(self $base, \Closure $taken): self
    {
        $code = $base;
        for ($number = 2; $taken($code->value); ++$number) {
            $code = new self(substr($base->value, 0, self::MAX_LENGTH - 4) . '_' . $number);
        }

        return $code;
    }
}

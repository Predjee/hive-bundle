<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Yiggle\Hive\Catalog\Application\View\PropertyPresenter;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;

/**
 * The values of a property visitors choose from, with their labels: its choices, yes and no, or the texts products have.
 *
 * @internal
 */
final readonly class FilterChoices
{
    /**
     * Of one property at once; more is no choice a visitor makes.
     */
    private const int MOST_SENT = 50;

    public function __construct(
        private FilterableProperties $properties,
        private PropertyPresenter $presenter,
    ) {
    }

    /**
     * What a visitor sent, without what is no value of the property.
     *
     * @return list<string>
     */
    public function sent(Attribute $attribute, mixed $values): array
    {
        $texts = \is_array($values) ? \array_slice(array_values(array_unique(array_filter($values, is_string(...)))), 0, self::MOST_SENT) : [];

        return match ($this->properties->storage($attribute)) {
            StorageKind::Option => array_values(array_intersect(array_map(strval(...), array_keys($this->labels($attribute, null, ''))), $texts)),
            StorageKind::Boolean => array_values(array_intersect(['1', '0'], $texts)),
            default => array_values(array_filter($texts, static fn (string $text): bool => $text !== '' && \strlen($text) <= 255)),
        };
    }

    /**
     * @param list<string>|null $values the values to label, null for all choices there are
     *
     * @return array<array-key, string> label by value, in the order of the choices, else by alphabet
     */
    public function labels(Attribute $attribute, ?array $values, string $locale): array
    {
        $labels = match ($this->properties->storage($attribute)) {
            StorageKind::Option => self::choices($attribute, $locale),
            StorageKind::Boolean => [
                '1' => $this->presenter->present($attribute, AttributeValue::of(StoredValue::boolean(true)), $locale)->text,
                '0' => $this->presenter->present($attribute, AttributeValue::of(StoredValue::boolean(false)), $locale)->text,
            ],
            StorageKind::Integer => self::numbers($values ?? [], $attribute),
            default => self::texts($values ?? []),
        };

        return $values === null ? $labels : array_intersect_key($labels, array_flip($values));
    }

    /**
     * @return array<array-key, string>
     */
    private static function choices(Attribute $attribute, string $locale): array
    {
        $labels = [];
        foreach ($attribute->getChoices() as $choice) {
            $labels[$choice->getCode()] = $choice->getLabels()->in($locale) ?? $choice->getLabels()->first();
        }

        return $labels;
    }

    /**
     * As digits, since most numbers to pick are years and sizes.
     *
     * @param list<string> $values
     *
     * @return array<array-key, string>
     */
    private static function numbers(array $values, Attribute $attribute): array
    {
        sort($values, \SORT_NUMERIC);
        $suffix = $attribute->getSettings()->string('suffix');

        return array_combine($values, array_map(static fn (string $value): string => trim($value . ' ' . $suffix), $values));
    }

    /**
     * @param list<string> $values
     *
     * @return array<array-key, string>
     */
    private static function texts(array $values): array
    {
        natcasesort($values);

        return array_combine($values, $values);
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Labels;

/**
 * How the catalogue setup reads its fields: a label is edited in one locale at a time, text is trimmed, and a field
 * left out (null) keeps what is stored while an emptied one clears it.
 *
 * @internal
 */
final class SetupFields
{
    private function __construct()
    {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public static function label(Labels $current, string $locale, ?string $text, string $property, bool $required = true, int $maxLength = Labels::MAX_LENGTH): Labels
    {
        try {
            $labels = $current->withText($locale, $text, $maxLength);

            return $required ? Labels::required($labels->all()) : $labels;
        } catch (CatalogRuleViolation $violation) {
            throw $violation->on($property);
        }
    }

    /**
     * Null when the field is left out or emptied; use `given()` to tell them apart.
     */
    public static function text(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : trim($value);
    }

    public static function given(?string $value): bool
    {
        return $value !== null;
    }
}

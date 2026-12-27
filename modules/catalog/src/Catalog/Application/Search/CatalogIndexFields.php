<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

/**
 * The search index of the catalogue: one document per product and locale, marked when the website shows it there.
 * Choices and yes-or-no values are tokens `<property>:<value>` in one field; each filterable number has one of a fixed
 * number of numbered fields (its search slot). The schema only follows the installed code, so no setup change needs it built
 * again.
 *
 * @internal
 */
final class CatalogIndexFields
{
    public const string INDEX = 'hive_catalog';

    public const string ID = 'id';

    public const string PRODUCT = 'productId';

    public const string LOCALE = 'locale';

    public const string PRODUCT_TYPE = 'productType';

    public const string CATEGORIES = 'categories';

    public const string NAME = 'name';

    public const string TEXT = 'text';

    public const string VALUES = 'attributeValues';

    /**
     * What it fits, as `<property>:<product id>`, or `<property>:*` for everything.
     */
    public const string FITS = 'fits';

    public const string EVERYTHING = '*';

    public const string SHOWN = 'shown';

    /**
     * The channels it is shown on; empty when there is only one.
     */
    public const string CHANNELS = 'channels';

    /**
     * Whether it can be ordered: not counted, or something left of the product or one active variant.
     */
    public const string AVAILABLE = 'available';

    private function __construct()
    {
    }

    public static function id(string $productId, string $locale): string
    {
        return $productId . ':' . $locale;
    }

    /**
     * How many properties can be filterable numbers at once.
     */
    public const int NUMBER_SLOTS = 16;

    public static function number(int $slot): string
    {
        return 'number_' . $slot;
    }

    /**
     * The lowest of a filterable number's values, as engines sort on one value only.
     */
    public static function sortNumber(int $slot): string
    {
        return 'sort_' . $slot;
    }

    /**
     * The numbers another slice adds, by its key.
     */
    public static function added(string $key): string
    {
        return 'added_' . $key;
    }

    public static function sortAdded(string $key): string
    {
        return 'sort_added_' . $key;
    }

    public static function token(string $code, string $value): string
    {
        return $code . ':' . $value;
    }
}

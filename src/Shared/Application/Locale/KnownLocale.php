<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Locale;

/**
 * Whether an address names a language that exists. `/xx/cart` looks like one, and no date or amount can be written in it.
 *
 * @internal
 */
final class KnownLocale
{
    private const string SHAPE = '/^[a-z]{2,3}(?:_[A-Za-z0-9]{2,8})*$/D';

    private function __construct()
    {
    }

    public static function is(string $locale): bool
    {
        return preg_match(self::SHAPE, $locale) === 1 && \in_array(\Locale::getPrimaryLanguage($locale), \ResourceBundle::getLocales('') ?: [], true);
    }
}

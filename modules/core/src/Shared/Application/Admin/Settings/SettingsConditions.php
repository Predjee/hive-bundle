<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Settings;

/**
 * Sulu caches a screen's metadata for every user, so the resource names what the current user may not change or see,
 * and these conditions disable and hide by those lists. Not with `in`: in Sulu's forms the lists are MobX arrays, which `in` never finds anything in.
 *
 * @internal
 */
final class SettingsConditions
{
    /**
     * The admin disables those fields.
     */
    public const string READ_ONLY_KEY = '_readOnly';

    /**
     * The admin leaves them out.
     */
    public const string HIDDEN_KEY = '_hidden';

    private function __construct()
    {
    }

    public static function disabledFor(string $readOnlyKey, ?string $condition = null): string
    {
        $readOnly = \sprintf('(%1$s && %1$s|includes(%2$s))', self::READ_ONLY_KEY, json_encode($readOnlyKey, \JSON_THROW_ON_ERROR));

        return $condition === null ? $readOnly : \sprintf('(%s) || %s', $condition, $readOnly);
    }

    public static function visibleFor(string $sectionKey): string
    {
        return \sprintf('!(%1$s && %1$s|includes(%2$s))', self::HIDDEN_KEY, json_encode($sectionKey, \JSON_THROW_ON_ERROR));
    }
}

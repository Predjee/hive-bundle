<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Login;

/**
 * The page of this site somebody wants to be on once they are logged in. It comes from the browser, so it is a path here and never the
 * address of another site.
 *
 * @internal
 */
final class ReturnPath
{
    public const string KEY = 'back';

    private const int MAX_LENGTH = 500;

    public static function of(string $path): ?string
    {
        return \strlen($path) <= self::MAX_LENGTH && preg_match('#^/(?!/)[^\\\\\x00-\x20\x7F]*$#D', $path) === 1 ? $path : null;
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Http;

use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Shared\Application\Url\HivePage;

/**
 * What the routes of the bundle's own website pages have in common.
 *
 * @internal
 */
final class PageRoute
{
    /**
     * The requirement of `_locale`, as Sulu writes languages in a URL.
     */
    public const string LOCALE = '[a-zA-Z]{2,3}(?:[_-][a-zA-Z]{2,4})?';

    private const string PREFIX = '/_hive/';

    private function __construct()
    {
    }

    /**
     * A page or action of the bundle, not one of the site.
     */
    public static function isOfHive(Request $request): bool
    {
        return $request->attributes->has(HivePage::ATTRIBUTE) || str_starts_with($request->getPathInfo(), self::PREFIX);
    }
}

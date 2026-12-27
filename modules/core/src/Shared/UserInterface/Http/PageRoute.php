<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Http;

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

    private function __construct()
    {
    }
}

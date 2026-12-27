<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Admin;

use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Shared\Application\Locale\KnownLocale;

/**
 * The locale whose labels a request reads or writes: Sulu sends it as `?locale=`, apart from the admin's own language.
 *
 * @internal
 */
final class ContentLocale
{
    private function __construct()
    {
    }

    public static function of(Request $request): string
    {
        $locale = $request->query->getString('locale');

        return KnownLocale::is($locale) ? $locale : $request->getLocale();
    }
}

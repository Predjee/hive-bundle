<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Symfony\Component\HttpFoundation\Request;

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

        return preg_match('/^[a-z]{2,3}(?:_[A-Za-z0-9]{2,8})*$/D', $locale) === 1 ? $locale : $request->getLocale();
    }
}

<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

/**
 * The admin views of a form kind that has a list of its own, for a menu item elsewhere.
 *
 * @api
 */
final class FormKindScreens
{
    private function __construct()
    {
    }

    /**
     * @param string $kind key of the form kind
     */
    public static function listView(string $kind): string
    {
        return FormAdminKeys::LIST_VIEW . '.kind.' . $kind;
    }

    /**
     * @param string $kind key of the form kind
     */
    public static function addView(string $kind): string
    {
        return FormAdminKeys::ADD_VIEW . '.kind.' . $kind;
    }
}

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

    /**
     * Only of a kind with tabs of its own, see {@see \Yiggle\Hive\Form\Application\Kind\FormKindWithScreenInterface}.
     *
     * @param string $kind key of the form kind
     */
    public static function editView(string $kind): string
    {
        return FormAdminKeys::EDIT_VIEW . '.kind.' . $kind;
    }

    /**
     * All of a kind with tabs of its own, where the back button goes; its list opens the only one at once.
     *
     * @param string $kind key of the form kind
     */
    public static function allView(string $kind): string
    {
        return self::listView($kind) . '.all';
    }

    /**
     * What a menu item for the kind stands for.
     *
     * @param string       $kind key of the form kind
     * @param list<string> $tabs
     *
     * @return list<string>
     */
    public static function childViews(string $kind, array $tabs = []): array
    {
        $edit = self::editView($kind);

        return [self::addView($kind), self::addView($kind) . '.details', ...($tabs === [] ? [] : [self::allView($kind), $edit, ...array_map(static fn (string $tab): string => $edit . '.' . $tab, $tabs)])];
    }
}

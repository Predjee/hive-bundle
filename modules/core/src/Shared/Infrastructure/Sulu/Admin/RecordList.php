<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderInterface;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

/**
 * A short list whose rows open a record. The resource's list answers rows with an `id`, a `label` and, as far as they help, a `sub` line and
 * `badges` of a `tone` and a `text`.
 *
 * @internal
 */
final class RecordList
{
    private function __construct()
    {
    }

    /**
     * Nothing to add here, and a row opens a record of another list: the one its `opens` names.
     *
     * @param list<string> $locales when that record has texts per language
     */
    public static function opening(ViewBuilderFactoryInterface $views, string $name, string $path, string $resourceKey, RecordListTexts $texts, string $view, array $locales = []): ViewBuilderInterface
    {
        return self::of($views, $name, $path, $resourceKey, $texts, false, $locales)->setOption('editView', $view);
    }

    /**
     * Opens `<name>.edit`; `<name>.add` too when the editor may add.
     *
     * @param list<string> $locales the content languages, when the records have texts per language
     */
    public static function of(ViewBuilderFactoryInterface $views, string $name, string $path, string $resourceKey, RecordListTexts $texts, bool $canAdd, array $locales = []): ViewBuilderInterface
    {
        $list = $views->createViewBuilder($name, $path . ($locales === [] ? '' : '/:locale'), HiveAdminKeys::RECORD_LIST_VIEW_TYPE)
            ->setOption('resourceKey', $resourceKey)
            ->setOption('texts', (array) $texts)
            ->setOption('locales', $locales)
            ->setOption('addView', $canAdd ? $name . '.add' : null)
            ->setOption('editView', $name . '.edit');

        return $locales === [] ? $list : $list->setAttributeDefault('locale', $locales[0]);
    }
}

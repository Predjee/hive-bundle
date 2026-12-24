<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderInterface;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

/**
 * The *Details* tab of a catalogue record as a Hive document, which saves in its save bar. Its form is the admin form
 * with the resource's key.
 *
 * @internal
 */
final class CatalogDocument
{
    private function __construct()
    {
    }

    /**
     * An add view opens `$editView` once saved; `$preview` shows Sulu's live preview beside a saved record.
     *
     * @param list<ToolbarAction> $actions `sulu_admin.save` among them turns on saving
     */
    public static function of(ViewBuilderFactoryInterface $views, string $parent, string $resourceKey, array $actions, ?string $editView = null, bool $preview = false): ViewBuilderInterface
    {
        $builder = $views->createViewBuilder($parent . '.details', '/details', HiveAdminKeys::SETTINGS_DOCUMENT_VIEW_TYPE)
            ->setOption('tabTitle', 'sulu_admin.details')
            ->setOption('resourceKey', $resourceKey)
            ->setOption('formKey', $resourceKey)
            ->setOption('toolbarActions', $actions)
            ->setOption('preview', $preview)
            ->setParent($parent);

        return $editView === null ? $builder : $builder->setOption('editView', $editView);
    }
}

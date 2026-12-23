<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;

/**
 * *Settings > Catalogue*: product types, properties and tabs, each a list with its add and edit form, per locale.
 *
 * @internal
 */
final readonly class CatalogSetupViews
{
    /**
     * List view => [resource key, path, tab title].
     */
    private const array LISTS = [
        CatalogAdminKeys::PRODUCT_TYPES_LIST_VIEW => [CatalogAdminKeys::RESOURCE_KEY_PRODUCT_TYPES, 'product-types', 'yiggle_hive.catalog.setup.product_types'],
        CatalogAdminKeys::PROPERTIES_LIST_VIEW => [CatalogAdminKeys::RESOURCE_KEY_PROPERTIES, 'properties', 'yiggle_hive.catalog.setup.properties'],
        CatalogAdminKeys::TABS_LIST_VIEW => [CatalogAdminKeys::RESOURCE_KEY_TABS, 'tabs', 'yiggle_hive.catalog.setup.tabs'],
    ];

    public function __construct(
        private ViewBuilderFactoryInterface $views,
        private ContentLocalesInterface $locales,
    ) {
    }

    /**
     * @return list<string> every view, so the navigation item stays selected on each of them
     */
    public static function names(): array
    {
        $names = [CatalogAdminKeys::SETUP_VIEW];
        foreach (array_keys(self::LISTS) as $list) {
            array_push($names, $list, $list . '.add', $list . '.add.details', $list . '.edit', $list . '.edit.details');
        }

        return $names;
    }

    public function add(ViewCollection $views, bool $canAdd, bool $canEdit, bool $canDelete): void
    {
        $views->add($this->views->createViewBuilder(CatalogAdminKeys::SETUP_VIEW, '/catalog-setup', 'sulu_admin.tabs'));
        $add = self::actions($canAdd, 'sulu_admin.add');
        $save = self::actions($canAdd, 'sulu_admin.save');
        $delete = self::actions($canDelete, 'sulu_admin.delete');
        $edit = [...self::actions($canEdit, 'sulu_admin.save'), ...$delete];
        foreach (self::LISTS as $list => [$resourceKey, $path, $title]) {
            $this->list($views, $list, $resourceKey, $path, $title, [...$add, ...$delete]);
            $this->form($views, $list, $resourceKey, '/catalog/' . $path . '/:locale/add', $save);
            $this->form($views, $list, $resourceKey, '/catalog/' . $path . '/:locale/:id', $edit);
        }
    }

    /**
     * @return list<ToolbarAction>
     */
    private static function actions(bool $allowed, string $action): array
    {
        return $allowed ? [new ToolbarAction($action)] : [];
    }

    /**
     * @param list<ToolbarAction> $actions
     */
    private function list(ViewCollection $views, string $list, string $resourceKey, string $path, string $title, array $actions): void
    {
        $locales = $this->locales->all();
        $views->add($this->views->createListViewBuilder($list, '/' . $path . '/:locale')
            ->setResourceKey($resourceKey)
            ->setListKey($resourceKey)
            ->setTabTitle($title)
            ->addListAdapters(['table'])
            ->addLocales($locales)
            ->setDefaultLocale($locales[0])
            ->addToolbarActions($actions)
            ->setAddView($list . '.add')
            ->setEditView($list . '.edit')
            ->disableColumnOptions()
            ->setParent(CatalogAdminKeys::SETUP_VIEW));
    }

    /**
     * @param list<ToolbarAction> $actions
     */
    private function form(ViewCollection $views, string $list, string $resourceKey, string $path, array $actions): void
    {
        $view = $list . (str_ends_with($path, '/add') ? '.add' : '.edit');
        $views->add($this->views->createResourceTabViewBuilder($view, $path)
            ->setResourceKey($resourceKey)
            ->addLocales($this->locales->all())
            ->setBackView($list)
            ->setTitleProperty('label'));
        $details = $this->views->createFormViewBuilder($view . '.details', '/details')
            ->setResourceKey($resourceKey)
            ->setFormKey($resourceKey)
            ->setTabTitle('sulu_admin.details')
            ->addToolbarActions($actions);
        if (str_ends_with($view, '.add')) {
            $details->setEditView($list . '.edit');
        }
        $views->add($details->setParent($view));
    }
}

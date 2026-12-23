<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin;

use Sulu\Bundle\ActivityBundle\Infrastructure\Sulu\Admin\View\ActivityViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;

/**
 * *Catalogue > Categories*: the tree, adding under a category, moving one, and its form.
 *
 * @internal
 */
final readonly class CategoryViews
{
    private const string ADD = CatalogAdminKeys::CATEGORIES_LIST_VIEW . '.add';

    private const string EDIT = CatalogAdminKeys::CATEGORIES_LIST_VIEW . '.edit';

    public function __construct(
        private ViewBuilderFactoryInterface $views,
        private ContentLocalesInterface $locales,
        private ?ActivityViewBuilderFactoryInterface $activity = null,
    ) {
    }

    public function add(ViewCollection $views, bool $canAdd, bool $canEdit, bool $canDelete): void
    {
        $locales = $this->locales->all();
        $views->add($this->views->createListViewBuilder(CatalogAdminKeys::CATEGORIES_LIST_VIEW, '/catalog/categories/:locale')
            ->setResourceKey(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES)
            ->setListKey(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES)
            ->setTitle('yiggle_hive.catalog.category.categories')
            ->addListAdapters(['tree_table'])
            ->addLocales($locales)
            ->setDefaultLocale($locales[0])
            ->addToolbarActions([
                ...self::action($canAdd, 'sulu_admin.add'),
                ...self::action($canEdit, 'sulu_admin.move'),
                ...self::action($canDelete, 'sulu_admin.delete'),
            ])
            ->setAddView(self::ADD)
            ->setEditView(self::EDIT));
        $this->forms($views, $locales, self::action($canAdd, 'sulu_admin.save'), [...self::action($canEdit, 'sulu_admin.save'), ...self::action($canDelete, 'sulu_admin.delete')]);
        if ($this->activity !== null) {
            $views->add($this->activity->createActivityListViewBuilder(self::EDIT . '.activity', '/activities', CatalogAdminKeys::RESOURCE_KEY_CATEGORIES)->setParent(self::EDIT));
        }
    }

    /**
     * @param list<string>        $locales
     * @param list<ToolbarAction> $addActions
     * @param list<ToolbarAction> $editActions
     */
    private function forms(ViewCollection $views, array $locales, array $addActions, array $editActions): void
    {
        foreach ([
            self::ADD => '/catalog/categories/:locale/add',
            self::EDIT => '/catalog/categories/:locale/:id',
        ] as $view => $path) {
            $views->add($this->views->createResourceTabViewBuilder($view, $path)
                ->setResourceKey(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES)
                ->addLocales($locales)
                ->setBackView(CatalogAdminKeys::CATEGORIES_LIST_VIEW)
                ->setTitleProperty('name'));
            $details = $this->views->createFormViewBuilder($view . '.details', '/details')
                ->setResourceKey(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES)
                ->setFormKey(CatalogAdminKeys::RESOURCE_KEY_CATEGORIES)
                ->setTabTitle('sulu_admin.details')
                ->addRouterAttributesToFormRequest(['parentId'])
                ->addToolbarActions($view === self::ADD ? $addActions : $editActions);
            if ($view === self::ADD) {
                $details->setEditView(self::EDIT);
            }
            $views->add($details->setParent($view));
        }
    }

    /**
     * @return list<ToolbarAction>
     */
    private static function action(bool $allowed, string $action): array
    {
        return $allowed ? [new ToolbarAction($action)] : [];
    }
}

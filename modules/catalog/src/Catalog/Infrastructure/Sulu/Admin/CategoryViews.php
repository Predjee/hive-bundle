<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin;

use Sulu\Bundle\ActivityBundle\Infrastructure\Sulu\Admin\View\ActivityViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Bundle\PreviewBundle\SuluPreviewBundle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordDocument;

/**
 * *Catalogue > Categories*: the tree as a list, and a category's document with adding below it and moving it.
 *
 * @internal
 */
final readonly class CategoryViews
{
    private const string ADD = CatalogAdminKeys::CATEGORIES_LIST_VIEW . '.add';

    private const string EDIT = CatalogAdminKeys::CATEGORIES_LIST_VIEW . '.edit';

    /**
     * @param array<string, class-string> $bundles the kernel's bundles, for Sulu's preview, which a host may leave out
     */
    public function __construct(
        private ViewBuilderFactoryInterface $views,
        private ContentLocalesInterface $locales,
        private ?ActivityViewBuilderFactoryInterface $activity = null,
        #[Autowire(param: 'kernel.bundles')]
        private array $bundles = [],
    ) {
    }

    public function add(ViewCollection $views, bool $canAdd, bool $canEdit, bool $canDelete): void
    {
        $locales = $this->locales->all();
        $views->add($this->views->createViewBuilder(CatalogAdminKeys::CATEGORIES_LIST_VIEW, '/catalog/categories/:locale', CatalogAdminKeys::CATEGORIES_VIEW_TYPE)
            ->setOption('locales', $locales)
            ->setOption('addView', $canAdd ? self::ADD : null)
            ->setOption('editView', self::EDIT)
            ->setAttributeDefault('locale', $locales[0]));
        $this->forms($views, $locales, self::action($canAdd, 'sulu_admin.save'), [
            ...self::action($canEdit, 'sulu_admin.save'),
            ...($canAdd ? [
                new ToolbarAction(CatalogAdminKeys::CATEGORY_ADD_BELOW_TOOLBAR_ACTION, [
                    'addView' => self::ADD,
                ])] : []),
            ...self::action($canEdit, CatalogAdminKeys::CATEGORY_MOVE_TOOLBAR_ACTION),
            ...self::action($canDelete, 'sulu_admin.delete'),
        ]);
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
            $views->add(RecordDocument::of($this->views, $view, CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $view === self::ADD ? $addActions : $editActions, $view === self::ADD ? self::EDIT : null, $view === self::EDIT && \in_array(SuluPreviewBundle::class, $this->bundles, true))
                ->setOption('routerAttributesToFormRequest', ['parentId']));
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
